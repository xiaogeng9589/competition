<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * 患者端「AI身边医生」真实百川 M3 Plus 咨询引擎 + 红牌拦截人工接管服务
 *
 * 就诊咨询四步流程：
 * 1. 情景识别与安抚（诊前导诊 / 诊后问药 / 饮食调护 / 症状反馈）
 * 2. 安全红牌硬拦截（新发危急症状 / 调药换药开方 -> 立即红牌推送本诊所主诊医生）
 * 3. 百川 M3 Plus 双锁受控生成（仅参考本诊所已人工发布的诊后医嘱与诊所信息，严禁编造或替代诊断）
 * 4. 温情留客闭环（引导按期复诊或点击「找医生」连通主诊医师，并为 PC 端医生提供百川 Plus 实时拟稿）
 */
class PatientAiDoctorService
{
    private const RED_CARD_SYMPTOM_PATTERNS = [
        '胸痛', '胸闷', '呼吸困难', '喘不过气', '气促', '呼吸急促',
        '高热', '高烧', '39度', '39.5', '40度', '持续高烧', '高热不退',
        '抽搐', '昏迷', '晕倒', '意识不清', '呕血', '便血', '咯血', '出血',
        '剧痛', '剧烈疼痛', '心悸', '过敏', '皮疹', '红疹', '浑身痒', '肿胀',
        '呕吐不止', '剧烈呕吐', '加重', '越来越严重', '恶化', '头晕恶心', '发抖',
    ];

    private const RED_CARD_MEDICATION_PATTERNS = [
        '换药', '加药', '减药', '停药', '加量', '减量', '改剂量', '多吃几片',
        '少吃几片', '开药', '开方', '开点药', '买什么药', '吃什么药好', '能不能吃',
        '换一种药', '调整用药', '处方',
    ];

    /**
     * 就诊咨询 4 大情景（患者端小程序一键进入对应咨询流程）
     *
     * @return array<int, array{key: string, label: string, desc: string, prompt: string}>
     */
    public static function consultationScenarios(): array
    {
        return [
            [
                'key' => 'pre_visit',
                'label' => '诊前导诊',
                'desc' => '不舒服先问问怎么看诊',
                'prompt' => '我最近有点不舒服，准备来诊所看看，就诊前需要先了解或准备什么？',
            ],
            [
                'key' => 'medication',
                'label' => '诊后问药',
                'desc' => '服药时间、漏服与间隔',
                'prompt' => '我想问一下诊后开的药应该怎么吃，饭前还是饭后，漏服怎么办？',
            ],
            [
                'key' => 'diet_care',
                'label' => '饮食忌口',
                'desc' => '日常饮食与居家调护',
                'prompt' => '恢复期间饮食有什么需要忌口的，日常居家怎么调理恢复更快？',
            ],
            [
                'key' => 'symptom_check',
                'label' => '症状反馈',
                'desc' => '服药后恢复情况与复诊判断',
                'prompt' => '我吃了两天药，症状减轻了一些但还有点轻微反复，想反馈一下，接下来该怎么观察、什么时候需要复诊？',
            ],
        ];
    }

    /**
     * 网络异常时的本地双锁科普兜底库
     *
     * @var array<int, array{keywords: string[], tag: string, answer: string}>
     */
    private const FALLBACK_KNOWLEDGE_BASE = [
        [
            'keywords' => ['怎么吃', '服药', '吃药', '饭前', '饭后', '漏服', '用药', '几次', '蒙脱石', '奥美拉唑'],
            'tag' => '双锁科普兜底 · 用药规范',
            'answer' => "用药通俗指引：\n1. 请严格按照本诊所医师确认的诊后医嘱或药袋说明服用，不要自行增减剂量。\n2. 护胃抑酸类多建议餐前温水服用；蒙脱石散建议温水搅匀空腹冲服，与其他药物间隔 1–2 小时。\n3. 偶有漏服且临近下次服药时间，按正常剂量服下一次即可，切勿双倍补服。\n如对具体药品用法拿不准，可随时点上方「找医生」核对。",
        ],
        [
            'keywords' => ['忌口', '饮食', '吃什么', '不能吃', '喝酒', '辛辣', '湿热', '调理'],
            'tag' => '双锁科普兜底 · 饮食与调护',
            'answer' => "诊后饮食与居家调护建议：\n1. 恢复期间以清淡温热、易消化食物为主，忌辛辣油腻、生冷冰饮、浓茶咖啡及饮酒。\n2. 规律作息、多喝温开水，避免熬夜和受凉。\n3. 若本诊所医师在您的诊后事项中有特别叮嘱，请优先按医嘱执行。",
        ],
        [
            'keywords' => ['准备', '导诊', '看诊', '挂号', '复诊', '预约'],
            'tag' => '双锁科普兜底 · 就诊指引',
            'answer' => "诊前与复诊准备建议：\n1. 来诊所前可以先整理好主要不适、持续时间、近期用过的药以及药物过敏史。\n2. 您可以直接在小程序首页点击「预约挂号」提前选时段，到店更省心。\n3. 若有既往检查单或化验单，建议一并带来方便医生全面评估。",
        ],
    ];

    public function getOrCreatePatientSession(object $account): array
    {
        $session = $this->findOrCreateSessionRow((int) $account->clinic_id, (int) $account->patient_id);

        return $this->formatPatientSessionPayload($session);
    }

    // 医生端每 10 秒刷新一次会话列表，允许漏掉两次轮询。
    public function markOnline(int $clinicId, int $userId): void
    {
        Cache::put("patient-chat:online:{$clinicId}:{$userId}", true, 30);
    }

    private function doctorOnline(int $clinicId, ?int $doctorId): bool
    {
        return $doctorId && Cache::has("patient-chat:online:{$clinicId}:{$doctorId}");
    }

    public function sendPatientMessage(object $account, string $rawContent, ?string $scenario = null): array
    {
        $content = trim($rawContent);
        $clinicId = (int) $account->clinic_id;
        $patientId = (int) $account->patient_id;
        $patientName = (string) (DB::table('patient_infos')->where('id', $patientId)->value('name') ?: '患者');

        $session = $this->findOrCreateSessionRow($clinicId, $patientId);
        $now = now();

        $messageId = DB::table('patient_portal_ai_messages')->insertGetId([
            'session_id' => $session->id,
            'clinic_id' => $clinicId,
            'patient_id' => $patientId,
            'sender_type' => 'patient',
            'sender_name' => $patientName,
            'content' => $content,
            'is_red_card' => false,
            'source_tag' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $doctor = $this->resolvePrimaryDoctor($clinicId);
        $doctorName = $doctor['name'];
        $online = $this->doctorOnline($clinicId, $doctor['id']);

        // 第二重锁优先：硬红牌安全拦截（绝不让大模型冒医疗风险）
        $redCard = $this->detectRedCard($content);
        if ($redCard['triggered']) {
            $replyText = "【红牌安全拦截】检测到您的描述涉及「{$redCard['reason']}」。\n\n为保障您的安全，AI 助手不对新发/加重症状下诊断，也不给出自行换药或调药建议。系统已第一时间置顶通知本诊所{$doctorName}亲自为您回复；如果当前不适较急，请直接拨打诊所电话或就近就医。";
            DB::table('patient_portal_ai_messages')->insert([
                'session_id' => $session->id,
                'clinic_id' => $clinicId,
                'patient_id' => $patientId,
                'sender_type' => 'ai',
                'reply_account_id' => $doctor['id'],
                'sender_name' => $doctorName,
                'content' => $replyText,
                'is_red_card' => true,
                'source_tag' => "红牌安全拦截 · 已转交{$doctorName}",
                'created_at' => $now->copy()->addSecond(),
                'updated_at' => $now->copy()->addSecond(),
            ]);

            DB::table('patient_portal_ai_sessions')->where('id', $session->id)->update([
                'status' => 'handoff_pending',
                'red_card_flag' => true,
                'red_card_reason' => $redCard['reason'],
                'unread_by_staff' => (int) $session->unread_by_staff + 1,
                'last_message' => mb_substr($content, 0, 200),
                'last_message_at' => $now,
                'updated_at' => $now,
            ]);

            return $this->formatPatientSessionPayload($this->reloadSession((int) $session->id));
        }

        // 患者明确要求人工或已有风险提醒时，离线也保留医生待办。
        $pending = $session->status === 'handoff_pending' || $session->red_card_flag;
        if ($pending || $online) {
            DB::table('patient_portal_ai_sessions')->where('id', $session->id)->update([
                'status' => $pending ? 'handoff_pending' : 'human_active',
                'assigned_staff_id' => $doctor['id'],
                'assigned_staff_name' => $doctorName,
                'unread_by_staff' => DB::raw('unread_by_staff + 1'),
                'last_message' => mb_substr($content, 0, 200),
                'last_message_at' => $now,
                'updated_at' => $now,
            ]);

            return $this->formatPatientSessionPayload($this->reloadSession((int) $session->id));
        }

        // 调用真实百川 M3 Plus 医疗大模型（按四步就诊咨询流程 + 双锁安全提示词生成）
        $aiResult = $this->generatePatientReplyWithBaichuan($clinicId, $patientId, (int) $session->id, $content, $doctor, $scenario);

        DB::transaction(function () use ($session, $messageId, $clinicId, $patientId, $doctor, $doctorName, $aiResult, $now, $content) {
            // 生成期间若医生已回复、患者追加了消息或请求人工，丢弃过时的回答。
            $current = DB::table('patient_portal_ai_sessions')->where('id', $session->id)->lockForUpdate()->first();
            if (!$current || $current->status === 'handoff_pending' || $current->red_card_flag
                || DB::table('patient_portal_ai_messages')->where('session_id', $session->id)->where('id', '>', $messageId)->exists()) {
                return;
            }
            DB::table('patient_portal_ai_messages')->insert([
                'session_id' => $session->id,
                'clinic_id' => $clinicId,
                'patient_id' => $patientId,
                'sender_type' => 'ai',
                'reply_account_id' => $doctor['id'],
                'sender_name' => $doctorName,
                'content' => $aiResult['content'],
                'is_red_card' => false,
                'source_tag' => $aiResult['source_tag'],
                'created_at' => $now->copy()->addSecond(),
                'updated_at' => $now->copy()->addSecond(),
            ]);

            DB::table('patient_portal_ai_sessions')->where('id', $session->id)->update([
                'status' => 'ai',
                'assigned_staff_id' => null,
                'assigned_staff_name' => null,
                'last_message' => mb_substr($content, 0, 200),
                'last_message_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return $this->formatPatientSessionPayload($this->reloadSession((int) $session->id));
    }

    public function requestManualHandoff(object $account, ?string $reason = null): array
    {
        $clinicId = (int) $account->clinic_id;
        $patientId = (int) $account->patient_id;
        $session = $this->findOrCreateSessionRow($clinicId, $patientId);
        $doctor = $this->resolvePrimaryDoctor($clinicId);
        $now = now();

        if ($session->status !== 'handoff_pending') {
            $reasonText = trim((string) $reason) !== '' ? trim((string) $reason) : "患者主动联系{$doctor['name']}咨询";
            DB::table('patient_portal_ai_messages')->insert([
                'session_id' => $session->id,
                'clinic_id' => $clinicId,
                'patient_id' => $patientId,
                'sender_type' => 'system',
                'sender_name' => '系统提示',
                'content' => "已为您连通{$doctor['name']}，请稍候回复；您也可以直接补充想问的内容。",
                'is_red_card' => false,
                'source_tag' => "已通知{$doctor['name']}",
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('patient_portal_ai_sessions')->where('id', $session->id)->update([
                'status' => 'handoff_pending',
                'red_card_reason' => $session->red_card_reason ?: $reasonText,
                'unread_by_staff' => max(1, (int) $session->unread_by_staff + 1),
                'last_message' => $session->last_message ?: "患者主动联系{$doctor['name']}",
                'last_message_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $this->formatPatientSessionPayload($this->reloadSession((int) $session->id));
    }

    public function staffList(int $clinicId): array
    {
        if (!Schema::hasTable('patient_portal_ai_sessions')) {
            return [
                'pending_count' => 0,
                'ai_handled_count' => 0,
                'human_active_count' => 0,
                'has_red_card' => false,
                'list' => [],
            ];
        }

        $rows = DB::table('patient_portal_ai_sessions as s')
            ->join('patient_infos as p', 'p.id', '=', 's.patient_id')
            ->where('s.clinic_id', $clinicId)
            ->whereNull('p.deleted_at')
            ->orderByRaw("CASE WHEN s.status = 'handoff_pending' AND s.red_card_flag = 1 THEN 0 WHEN s.status = 'handoff_pending' THEN 1 WHEN s.unread_by_staff > 0 THEN 2 WHEN s.status = 'human_active' THEN 3 WHEN s.status = 'ai' THEN 4 ELSE 5 END")
            ->orderByDesc('s.last_message_at')
            ->orderByDesc('s.id')
            ->limit(60)
            ->get([
                's.id',
                's.patient_id',
                's.status',
                's.red_card_flag',
                's.red_card_reason',
                's.assigned_staff_id',
                's.assigned_staff_name',
                's.unread_by_staff',
                's.last_message',
                's.last_message_at',
                'p.name as patient_name',
                'p.phone as patient_phone',
                'p.gender as patient_gender',
                'p.age as patient_age',
            ]);

        $pendingCount = 0;
        $aiHandledCount = 0;
        $humanActiveCount = 0;
        $hasRedCard = false;
        $list = [];

        foreach ($rows as $row) {
            $needsAttention = $row->status === 'handoff_pending' || (int) $row->unread_by_staff > 0;
            if ($needsAttention) {
                $pendingCount += max(1, (int) $row->unread_by_staff);
                if ($row->red_card_flag) {
                    $hasRedCard = true;
                }
            }
            if ($row->status === 'ai') {
                $aiHandledCount++;
            } elseif ($row->status === 'human_active') {
                $humanActiveCount++;
            }

            $list[] = [
                'id' => (int) $row->id,
                'patient_id' => (int) $row->patient_id,
                'patient_name' => (string) $row->patient_name,
                'patient_phone' => (string) ($row->patient_phone ?? ''),
                'patient_gender' => (int) ($row->patient_gender ?? 0),
                'patient_age' => $row->patient_age !== null ? (int) $row->patient_age : null,
                'status' => (string) $row->status,
                'red_card_flag' => (bool) $row->red_card_flag,
                'red_card_reason' => (string) ($row->red_card_reason ?? ''),
                'assigned_staff_id' => $row->assigned_staff_id ? (int) $row->assigned_staff_id : null,
                'assigned_staff_name' => (string) ($row->assigned_staff_name ?? ''),
                'unread_by_staff' => (int) $row->unread_by_staff,
                'needs_attention' => $needsAttention,
                'last_message' => (string) ($row->last_message ?? ''),
                'last_message_at' => $row->last_message_at ? (string) $row->last_message_at : '',
            ];
        }

        return [
            'pending_count' => $pendingCount,
            'ai_handled_count' => $aiHandledCount,
            'human_active_count' => $humanActiveCount,
            'has_red_card' => $hasRedCard,
            'list' => $list,
        ];
    }

    public function staffDetail(int $clinicId, int $sessionId): array
    {
        $session = DB::table('patient_portal_ai_sessions as s')
            ->join('patient_infos as p', 'p.id', '=', 's.patient_id')
            ->where('s.id', $sessionId)
            ->where('s.clinic_id', $clinicId)
            ->whereNull('p.deleted_at')
            ->first([
                's.*',
                'p.name as patient_name',
                'p.phone as patient_phone',
                'p.gender as patient_gender',
                'p.age as patient_age',
                'p.allergy_history',
            ]);
        abort_unless($session, 404, '未找到该患者咨询会话');

        $messages = $this->loadMessages((int) $session->id, $this->resolvePrimaryDoctor($clinicId));
        $clinicalContext = $this->loadPatientClinicalContext($clinicId, (int) $session->patient_id);
        $aiSuggestions = $this->buildDoctorReplySuggestions($session, $clinicalContext);

        return [
            'session' => [
                'id' => (int) $session->id,
                'patient_id' => (int) $session->patient_id,
                'patient_name' => (string) $session->patient_name,
                'patient_phone' => (string) ($session->patient_phone ?? ''),
                'patient_gender' => (int) ($session->patient_gender ?? 0),
                'patient_age' => $session->patient_age !== null ? (int) $session->patient_age : null,
                'allergy_history' => (string) ($session->allergy_history ?? ''),
                'status' => (string) $session->status,
                'red_card_flag' => (bool) $session->red_card_flag,
                'red_card_reason' => (string) ($session->red_card_reason ?? ''),
                'assigned_staff_id' => $session->assigned_staff_id ? (int) $session->assigned_staff_id : null,
                'assigned_staff_name' => (string) ($session->assigned_staff_name ?? ''),
                'unread_by_staff' => (int) $session->unread_by_staff,
                'recent_diagnosis' => $clinicalContext['diagnosis'],
                'recent_drugs' => $clinicalContext['drugs'],
                'visit_count' => $clinicalContext['visit_count'],
            ],
            'ai_suggestions' => $aiSuggestions,
            'messages' => $messages,
        ];
    }

    /**
     * PC 端「AI 帮我写回复」：调用真实百川 M3 Plus，结合患者诊断/用药与对话历史为医生即时起草亲切专业的回复
     */
    public function generateDoctorDraftWithBaichuan(int $clinicId, object $staffUser, int $sessionId): array
    {
        $detail = $this->staffDetail($clinicId, $sessionId);
        $session = $detail['session'];
        $messages = $detail['messages'];
        $doctorName = trim((string) ($staffUser->real_name ?: $staffUser->username ?: '林医生'));

        $historyText = collect(array_slice($messages, -8))
            ->map(function (array $m) {
                $role = match ($m['sender_type']) {
                    'patient' => '患者',
                    'staff' => '医生',
                    'ai' => 'AI助手',
                    default => '系统',
                };
                return "{$role}：{$m['content']}";
            })
            ->implode("\n");

        $drugsText = !empty($session['recent_drugs']) ? implode('、', $session['recent_drugs']) : '暂无';
        $diagText = $session['recent_diagnosis'] !== '' ? $session['recent_diagnosis'] : '暂无';
        $allergyText = $session['allergy_history'] !== '' ? $session['allergy_history'] : '未记录';
        $redCardText = $session['red_card_flag'] ? "是（{$session['red_card_reason']}）" : '否';

        $prompt = <<<PROMPT
你是基层诊所主诊医生「{$doctorName}」的个人回复起草助手。请直接以「{$doctorName}」本人的口吻，帮医生写一段马上可以发给患者的微信风格回复。

【核心要求】
1. 口吻温暖、接地气、让人放心，像熟悉的家门口医生说话，不要官腔、不要套模板。
2. 字数控制在 70–150 字，纯文本输出，严禁使用 Markdown 标题、星号加粗、项目符号列表或文献角标（如 ^[1]^），不要追问是否检索文献。
3. 严禁线上直接开新处方或建议患者自行加减处方药；若涉及急症红牌，先安抚并追问关键症状，明确提醒尽快到诊所复诊或就近急诊。
4. 结尾自然体现医生本人关怀，鼓励有变化随时发消息或在小程序预约复诊。

【患者背景（仅医生可见）】
- 患者姓名：{$session['patient_name']}
- 最近诊断：{$diagText}
- 近期用药：{$drugsText}
- 过敏史：{$allergyText}
- 是否红牌预警：{$redCardText}

【近期对话】
{$historyText}

请直接输出医生要发送的回复正文：
PROMPT;

        $baichuanText = $this->callBaichuanChat([
            ['role' => 'user', 'content' => $prompt],
        ], 30, 512);

        if ($baichuanText !== null) {
            return [
                'draft' => $baichuanText,
                'model' => 'Baichuan-M3-Plus',
                'fallback' => false,
            ];
        }

        $fallback = $detail['ai_suggestions'][0]['text']
            ?? "{$session['patient_name']}您好，我是{$doctorName}，已经看到您的消息。方便的话跟我说下目前具体哪里不舒服、持续多久了，必要时可以随时预约来诊所我亲自帮您看看。";

        return [
            'draft' => $fallback,
            'model' => 'local-fallback',
            'fallback' => true,
        ];
    }

    public function staffReply(int $clinicId, object $staffUser, int $sessionId, string $content): array
    {
        $session = DB::table('patient_portal_ai_sessions')
            ->where('id', $sessionId)
            ->where('clinic_id', $clinicId)
            ->first();
        abort_unless($session, 404, '未找到该患者咨询会话');

        $this->markOnline($clinicId, (int) $staffUser->id);
        $doctorReplied = $this->resolvePrimaryDoctor($clinicId)['id'] === (int) $staffUser->id;
        $text = trim($content);
        $staffName = trim((string) ($staffUser->real_name ?: $staffUser->username ?: '本诊所医师'));
        $now = now();

        DB::table('patient_portal_ai_messages')->insert([
            'session_id' => $session->id,
            'clinic_id' => $clinicId,
            'patient_id' => $session->patient_id,
            'sender_type' => 'staff',
            'reply_account_id' => (int) $staffUser->id,
            'sender_name' => $staffName,
            'content' => $text,
            'is_red_card' => false,
            'source_tag' => "{$staffName}回复",
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('patient_portal_ai_sessions')->where('id', $session->id)->update([
            'status' => 'human_active',
            'assigned_staff_id' => (int) $staffUser->id,
            'assigned_staff_name' => $staffName,
            // 主诊医生已回复，原风险消息仍保留在会话记录中。
            'red_card_flag' => $doctorReplied ? false : $session->red_card_flag,
            'red_card_reason' => $doctorReplied ? null : $session->red_card_reason,
            'unread_by_staff' => 0,
            'last_message' => mb_substr($text, 0, 200),
            'last_message_at' => $now,
            'updated_at' => $now,
        ]);

        // 若该患者在患者端仍有待回复留言 / 待解释诊后事项，一并同步为已回复，避免重复处理
        if (Schema::hasTable('patient_portal_items')) {
            DB::table('patient_portal_items')
                ->where('clinic_id', $clinicId)
                ->where('patient_id', $session->patient_id)
                ->whereIn('status', ['pending', 'needs_help'])
                ->update([
                    'reply' => $text,
                    'replied_by' => (int) $staffUser->id,
                    'status' => 'replied',
                    'updated_at' => $now,
                ]);
        }

        return $this->staffDetail($clinicId, $sessionId);
    }

    /**
     * 将小程序端提交的留言 / 诊后待解释事项统一汇入右上角「患者咨询」收件箱
     */
    public function ingestPortalMessage(int $clinicId, int $patientId, string $title, string $content): void
    {
        if (!Schema::hasTable('patient_portal_ai_sessions') || !Schema::hasTable('patient_portal_ai_messages')) {
            return;
        }

        $body = trim($content);
        if ($body === '') {
            return;
        }

        $session = $this->findOrCreateSessionRow($clinicId, $patientId);
        $patientName = (string) (DB::table('patient_infos')->where('id', $patientId)->value('name') ?: '患者');
        $text = $title !== '' ? "【{$title}】{$body}" : $body;
        $now = now();

        DB::table('patient_portal_ai_messages')->insert([
            'session_id' => $session->id,
            'clinic_id' => $clinicId,
            'patient_id' => $patientId,
            'sender_type' => 'patient',
            'sender_name' => $patientName,
            'content' => $text,
            'is_red_card' => false,
            'source_tag' => '患者端留言',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('patient_portal_ai_sessions')->where('id', $session->id)->update([
            'status' => 'handoff_pending',
            'red_card_reason' => $session->red_card_reason ?: ($title !== '' ? "患者端{$title}" : '患者端留言待回复'),
            'unread_by_staff' => ((int) $session->unread_by_staff) + 1,
            'last_message' => mb_substr($text, 0, 200),
            'last_message_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * 调用真实 Baichuan-M3-Plus，结合四步就诊咨询流程与安全双锁提示词回复患者
     *
     * @param  array{id: int|null, name: string, avatar: string, title: string, dept_name: string}  $doctor
     * @return array{content: string, source_tag: string}
     */
    private function generatePatientReplyWithBaichuan(
        int $clinicId,
        int $patientId,
        int $sessionId,
        string $latestQuestion,
        array $doctor,
        ?string $scenario = null
    ): array {
        $clinic = DB::table('clinic_infos')->where('id', $clinicId)->first(['name', 'scope', 'hours', 'phone', 'address']);
        $clinicName = trim((string) ($clinic->name ?? '本诊所'));
        $clinicHours = trim((string) ($clinic->hours ?? '')) ?: '08:30-18:00';
        $clinicScope = trim((string) ($clinic->scope ?? '')) ?: '全科、内科、中医科';

        // 第一重锁：仅读取本诊所已人工发布给该患者的诊后事项（绝不读取未发布内部病历原文或医生草稿）
        $publishedItems = DB::table('patient_portal_items')
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId)
            ->whereNotNull('published_at')
            ->whereIn('kind', ['care', 'visit', 'message'])
            ->orderByDesc('id')
            ->limit(3)
            ->get(['title', 'content']);

        $publishedContext = $publishedItems->isEmpty()
            ? '暂无已发布的专属诊后医嘱卡（仅可基于通用安全科普与就诊引导作答，不得编造患者病历或具体处方）。'
            : $publishedItems->map(fn ($i) => "· {$i->title}：{$i->content}")->implode("\n");

        $scenarioLabel = match ($scenario) {
            'pre_visit' => '诊前导诊（引导收集主诉/病程/过敏史、说明就诊准备与预约挂号）',
            'medication' => '诊后问药（通俗解释服药方法、漏服处理、中西药间隔，严禁擅自调药）',
            'diet_care' => '饮食忌口与居家调护（结合岭南/广西气候给出宜吃、忌吃、护理建议）',
            'symptom_check' => '症状反馈与风险评估（追问持续时间/伴随症状，给出何时必须立刻找医生或就医的警戒线）',
            default => '智能识别情景并按四步咨询流程作答',
        };

        $instruction = <<<PROMPT
你是「{$clinicName}」主诊医生「{$doctor['name']}（{$doctor['dept_name']}）」的 24 小时 AI 身边医生助手。不得自称医生本人，也不得声称医生已审阅或确认本条回复。

【你的定位】
帮「{$doctor['name']}」优先接待患者的日常咨询，用大白话把问题讲清楚，让患者安心，并把信任沉淀回本诊所和{$doctor['name']}本人。

【标准四步就诊咨询流程（严格按情景灵活执行）】
第 1 步（共情定位）：先用一句自然温暖的话回应患者关切。
第 2 步（精准解答或追问）：
- 属于「诊前导诊」：若信息不全，简洁追问 1–2 个关键问题（如主要不适、持续几天、有无发热或过敏史），并提示到店前准备事项。
- 属于「诊后问药」：优先依据下方已发布的诊后事项卡，结合安全用药常识用 2–3 条短句讲清怎么吃、漏服怎么处理。
- 属于「饮食调护」：结合南方/广西气候特点，清晰给出「建议吃 / 尽量少吃 / 居家注意」3 点实用建议。
- 属于「症状反馈」：询问变化时间与伴随表现，明确告知哪些危险信号需立刻就医或点上方「找{$doctor['name']}」。
第 3 步（安全红线）：严禁替医生下确定诊断，严禁推荐患者自行买新处方药或加减/停用既有药物，不得编造患者未提供的病历信息。
第 4 步（留客收尾）：结尾用 1 句自然的话衔接本诊所服务（如「如有变化可随时点右上角找{$doctor['name']}，或在首页预约复诊」）。

【输出风格】
- 必须像微信聊天一样通俗易懂，让中老年患者 10 秒看懂，不要堆砌英文医学术语；
- 严禁使用 Markdown 语法（不要出现 **、###、``` 等符号），严禁出现文献角标（如 ^[1]^），严禁反问「需要我帮你检索文献吗」；
- 用自然的换行和「1. 2. 3.」即可，总字数控制在 120–240 字，精炼不啰嗦。

【当前诊所信息】
诊所：{$clinicName}｜科室：{$clinicScope}｜营业时间：{$clinicHours}
当前咨询情景：{$scenarioLabel}

【本诊所已人工发布的该患者诊后事项（仅限参考此项）】
{$publishedContext}
PROMPT;

        // 组装多轮历史（Baichuan-M3-Plus 仅接受 user / assistant，且必须以 user 开头、严格交替）
        $recentRows = DB::table('patient_portal_ai_messages')
            ->where('session_id', $sessionId)
            ->whereIn('sender_type', ['patient', 'ai', 'staff'])
            ->orderByDesc('id')
            ->limit(7)
            ->get(['sender_type', 'content'])
            ->reverse()
            ->values();

        $chatMessages = [];
        foreach ($recentRows as $row) {
            $role = $row->sender_type === 'patient' ? 'user' : 'assistant';
            $text = trim((string) $row->content);
            if ($text === '') {
                continue;
            }
            if ($chatMessages === [] && $role !== 'user') {
                continue; // 首条必须是 user
            }
            $lastIdx = count($chatMessages) - 1;
            if ($lastIdx >= 0 && $chatMessages[$lastIdx]['role'] === $role) {
                $chatMessages[$lastIdx]['content'] .= "\n".$text;
            } else {
                $chatMessages[] = ['role' => $role, 'content' => $text];
            }
        }

        if ($chatMessages === [] || end($chatMessages)['role'] !== 'user') {
            $chatMessages[] = ['role' => 'user', 'content' => $latestQuestion];
        }

        // 将系统提示词注入第一条 user 消息头部（适配 Baichuan-M3-Plus 规范）
        $chatMessages[0]['content'] = $instruction."\n\n【患者咨询内容】\n".$chatMessages[0]['content'];

        $baichuanReply = $this->callBaichuanChat($chatMessages, 30, 800);
        if ($baichuanReply !== null) {
            return [
                'content' => $baichuanReply,
                'source_tag' => 'Baichuan-M3-Plus · 双锁咨询流程',
            ];
        }

        // 网络超时或异常时的平滑本地兜底
        return $this->fallbackLocalAnswer($latestQuestion, $doctor['name']);
    }

    /**
     * 调用真实百川 M3 Plus Chat Completions API（非流式）
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    private function callBaichuanChat(array $messages, int $timeoutSec = 30, int $maxTokens = 800): ?string
    {
        $config = config('services.baichuan', []);
        $apiKey = trim((string) ($config['api_key'] ?? ''));
        if ($apiKey === '') {
            return null;
        }

        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://api.baichuan-ai.com/v1'), '/');
        $model = trim((string) ($config['model'] ?? 'Baichuan-M3-Plus')) ?: 'Baichuan-M3-Plus';

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->connectTimeout(8)
                ->timeout($timeoutSec)
                ->post($baseUrl.'/chat/completions', [
                    'model' => $model,
                    'messages' => $messages,
                    'temperature' => 0.35,
                    'max_tokens' => $maxTokens,
                    'stream' => false,
                ]);

            if ($response->failed()) {
                Log::error('PatientAiDoctor Baichuan API failed', [
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 300),
                ]);
                return null;
            }

            $content = trim((string) ($response->json('choices.0.message.content') ?? ''));
            if ($content === '') {
                return null;
            }

            // 清理可能出现的 Markdown 加粗/标题符号、文献角标（如 ^[1]^）与模型自带的末尾文献检索提示
            $cleaned = preg_replace('/\*\*(.*?)\*\*/u', '$1', $content) ?? $content;
            $cleaned = preg_replace('/^#{1,6}\s*/mu', '', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/\s*\^\[\d+\]\^/u', '', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/\n+我建议你进一步查阅[\s\S]*$/u', '', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/\n+你(?:是否)?需要我帮你检索[\s\S]*$/u', '', $cleaned) ?? $cleaned;

            return trim($cleaned);
        } catch (\Throwable $e) {
            Log::error('PatientAiDoctor Baichuan exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * @return array{content: string, source_tag: string}
     */
    private function fallbackLocalAnswer(string $question, string $doctorName): array
    {
        foreach (self::FALLBACK_KNOWLEDGE_BASE as $entry) {
            foreach ($entry['keywords'] as $kw) {
                if (mb_stripos($question, $kw) !== false) {
                    return ['content' => $entry['answer'], 'source_tag' => $entry['tag']];
                }
            }
        }

        return [
            'content' => "您好，我暂时无法为您确定这个问题的具体结论。为了不误导您，您可以直接点右上角「找{$doctorName}」，由{$doctorName}亲自为您解答。",
            'source_tag' => '安全兜底保护',
        ];
    }

    private function findOrCreateSessionRow(int $clinicId, int $patientId): object
    {
        $existing = DB::table('patient_portal_ai_sessions')
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId)
            ->first();

        if ($existing) {
            return $existing;
        }

        $doctor = $this->resolvePrimaryDoctor($clinicId);
        $doctorName = $doctor['name'];
        $now = now();
        $online = $this->doctorOnline($clinicId, $doctor['id']);
        $id = DB::table('patient_portal_ai_sessions')->insertGetId([
            'clinic_id' => $clinicId,
            'patient_id' => $patientId,
            'status' => $online ? 'human_active' : 'ai',
            'red_card_flag' => false,
            'unread_by_staff' => 0,
            'last_message' => $online ? '' : "您好，我是{$doctorName}的 AI 助手",
            'last_message_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($online) {
            return $this->reloadSession($id);
        }

        DB::table('patient_portal_ai_messages')->insert([
            'session_id' => $id,
            'clinic_id' => $clinicId,
            'patient_id' => $patientId,
            'sender_type' => 'ai',
            'reply_account_id' => $doctor['id'],
            'sender_name' => $doctorName,
            'content' => "您好！我是{$doctorName}的 AI 助手。\n您可以直接点下面的情景按钮，或打字问我用药、忌口、看诊准备等问题；如果突然不舒服或想直接问{$doctorName}，随时点右上角「找{$doctorName}」。",
            'is_red_card' => false,
            'source_tag' => 'Baichuan-M3-Plus · 诊所守护',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $this->reloadSession($id);
    }

    private function reloadSession(int $sessionId): object
    {
        return DB::table('patient_portal_ai_sessions')->where('id', $sessionId)->first();
    }

    private function loadMessages(int $sessionId, array $doctor): array
    {
        return DB::table('patient_portal_ai_messages')
            ->where('session_id', $sessionId)
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->map(function (object $m) use ($doctor) {
                $name = (string) ($m->sender_name ?? '');
                if ($m->sender_type === 'ai') {
                    $name = preg_replace('/的\s*AI\s*助手$/u', '', $name) ?: $doctor['name'];
                }
                $isDoctor = in_array($m->sender_type, ['ai', 'staff'], true)
                    && ($m->reply_account_id !== null
                        ? (int) $m->reply_account_id === $doctor['id']
                        : $name === $doctor['name']);

                return [
                    'id' => (int) $m->id,
                    'sender_type' => (string) $m->sender_type,
                    'sender_name' => $name,
                    'sender_avatar' => $isDoctor ? $doctor['avatar'] : '',
                    'content' => (string) $m->content,
                    'is_red_card' => (bool) $m->is_red_card,
                    'source_tag' => (string) ($m->source_tag ?? ''),
                    'created_at' => (string) $m->created_at,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{id: int|null, name: string, avatar: string, title: string, dept_name: string}
     */
    private function resolvePrimaryDoctor(int $clinicId): array
    {
        $fallback = ['id' => null, 'name' => '本诊所医师', 'avatar' => '', 'title' => '主治医师', 'dept_name' => '全科'];
        if (!Schema::hasTable('dept_doctor_relations') || !Schema::hasTable('clinic_departments') || !Schema::hasTable('users')) {
            return $fallback;
        }

        $select = ['u.id', 'u.real_name', 'd.name as dept_name'];
        if (Schema::hasColumn('users', 'avatar')) {
            $select[] = 'u.avatar';
        }
        $query = DB::table('dept_doctor_relations as r')
            ->join('clinic_departments as d', 'd.id', '=', 'r.dept_id')
            ->join('users as u', 'u.id', '=', 'r.doctor_id')
            ->where('d.clinic_id', $clinicId)
            ->whereNull('r.deleted_at')
            ->whereNull('d.deleted_at')
            ->whereNull('u.deleted_at')
            ->where('u.status', 1);

        if (Schema::hasTable('roles') && Schema::hasColumn('users', 'role_id')) {
            $query->leftJoin('roles as role', 'role.id', '=', 'u.role_id');
            $select[] = 'role.name as role_name';
            if (Schema::hasColumn('roles', 'code')) {
                $query->whereIn('role.code', ['DOCTOR_ADMIN', 'DOCTOR'])
                    ->orderByRaw("CASE WHEN role.code = 'DOCTOR_ADMIN' THEN 0 ELSE 1 END");
            }
        }

        $row = $query->orderByDesc('r.is_primary')->orderBy('r.doctor_id')->first($select);
        if (!$row) {
            return $fallback;
        }

        return [
            'id' => (int) $row->id,
            'name' => trim((string) ($row->real_name ?: '本诊所医师')),
            'avatar' => trim((string) ($row->avatar ?? '')),
            'title' => trim((string) ($row->role_name ?? '')) ?: '执业医师',
            'dept_name' => trim((string) ($row->dept_name ?? '')) ?: '全科',
        ];
    }

    /**
     * @return array{diagnosis: string, drugs: string[], visit_count: int}
     */
    private function loadPatientClinicalContext(int $clinicId, int $patientId): array
    {
        $diagnosis = '';
        $drugs = [];
        $visitCount = 0;

        if (Schema::hasTable('patient_visit_records')) {
            $visitCount = (int) DB::table('patient_visit_records')
                ->where('clinic_id', $clinicId)
                ->where('patient_id', $patientId)
                ->whereNull('deleted_at')
                ->count();
        }

        if (Schema::hasTable('diagnosis_orders')) {
            $diagnosis = (string) (DB::table('diagnosis_orders')
                ->where('clinic_id', $clinicId)
                ->where('patient_id', $patientId)
                ->whereNull('deleted_at')
                ->orderByDesc('id')
                ->value('diagnosis_name') ?? '');
        }

        if (Schema::hasTable('prescription_orders') && Schema::hasTable('prescription_drug_items') && Schema::hasTable('drug_infos')) {
            $latestRxId = DB::table('prescription_orders')
                ->where('clinic_id', $clinicId)
                ->where('patient_id', $patientId)
                ->whereNull('deleted_at')
                ->orderByDesc('id')
                ->value('id');
            if ($latestRxId) {
                $drugs = DB::table('prescription_drug_items as i')
                    ->join('drug_infos as d', 'd.id', '=', 'i.drug_id')
                    ->where('i.prescription_id', $latestRxId)
                    ->pluck('d.name')
                    ->unique()
                    ->values()
                    ->all();
            }
        }

        return [
            'diagnosis' => $diagnosis,
            'drugs' => $drugs,
            'visit_count' => $visitCount,
        ];
    }

    /**
     * @param  array{diagnosis: string, drugs: string[], visit_count: int}  $ctx
     * @return array<int, array{label: string, text: string}>
     */
    private function buildDoctorReplySuggestions(object $session, array $ctx): array
    {
        $name = (string) ($session->patient_name ?? '您');
        $diagPart = $ctx['diagnosis'] !== '' ? "结合您上次「{$ctx['diagnosis']}」的情况，" : '';
        $drugPart = $ctx['drugs'] !== [] ? '（目前在用：'.implode('、', array_slice($ctx['drugs'], 0, 2)).'）' : '';

        return [
            [
                'label' => '安抚评估并引导复诊',
                'text' => "{$name}您好，我是林医生，看到您的消息立刻过来回复您。{$diagPart}请先不要自行加减药{$drugPart}，方便的话发一下目前持续多久了，必要时随时约个号过来我亲自帮您看。",
            ],
        ];
    }

    private function formatPatientSessionPayload(object $session): array
    {
        $doctor = $this->resolvePrimaryDoctor((int) $session->clinic_id);
        $scenarios = self::consultationScenarios();
        $online = $this->doctorOnline((int) $session->clinic_id, $doctor['id']);
        $pending = $session->status === 'handoff_pending' || $session->red_card_flag;

        return [
            'session' => [
                'id' => (int) $session->id,
                'status' => $pending ? 'handoff_pending' : ($online ? 'human_active' : 'ai'),
                'red_card_flag' => (bool) $session->red_card_flag,
                'red_card_reason' => (string) ($session->red_card_reason ?? ''),
                'assigned_staff_name' => $online ? $doctor['name'] : '',
            ],
            'doctor' => array_diff_key($doctor, ['id' => true]),
            'ai_model' => 'Baichuan-M3-Plus',
            'scenarios' => $scenarios,
            'quick_questions' => array_column($scenarios, 'prompt'),
            'messages' => $this->loadMessages((int) $session->id, $doctor),
        ];
    }

    /**
     * @return array{triggered: bool, reason: string}
     */
    private function detectRedCard(string $content): array
    {
        $matchedSymptoms = [];
        foreach (self::RED_CARD_SYMPTOM_PATTERNS as $kw) {
            if (mb_stripos($content, $kw) !== false) {
                $matchedSymptoms[] = $kw;
            }
        }
        if ($matchedSymptoms !== []) {
            return [
                'triggered' => true,
                'reason' => '新发或加重症状（'.implode('、', array_slice(array_unique($matchedSymptoms), 0, 3)).'）',
            ];
        }

        $matchedMeds = [];
        foreach (self::RED_CARD_MEDICATION_PATTERNS as $kw) {
            if (mb_stripos($content, $kw) !== false) {
                $matchedMeds[] = $kw;
            }
        }
        if ($matchedMeds !== []) {
            return [
                'triggered' => true,
                'reason' => '调药或开方需求（'.implode('、', array_slice(array_unique($matchedMeds), 0, 3)).'）',
            ];
        }

        return ['triggered' => false, 'reason' => ''];
    }
}
