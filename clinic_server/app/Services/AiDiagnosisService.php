<?php

namespace App\Services;

use App\Models\Patient\AiDiagnosisLog;
use App\Models\Patient\PatientInfo;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiDiagnosisService
{
    private string $apiKey;
    private string $baseUrl;
    private string $model;
    private int $timeout;
    private int $maxTokens;
    private float $temperature;
    private string $provider;

    // 支持的 AI 提供商
    private const PROVIDERS = ['baichuan', 'baichuan_m3'];

    public function __construct()
    {
        // 默认使用百川智能
        $this->setProvider('baichuan');
    }

    /**
     * 切换 AI 提供商
     */
    public function setProvider(string $provider): self
    {
        if (!in_array($provider, self::PROVIDERS)) {
            $provider = 'baichuan';
        }

        $this->provider = $provider;

        $defaults = [
            'baichuan' => [
                'base_url' => 'https://api.baichuan-ai.com/v1',
                'model' => 'Baichuan4-Turbo',
            ],
            'baichuan_m3' => [
                'base_url' => 'https://api.baichuan-ai.com/v1',
                'model' => 'Baichuan-M3',
            ],
        ];

        $default = $defaults[$provider] ?? $defaults['baichuan'];

        // baichuan_m3 复用 baichuan 的配置（同一个 API key 和 base_url）
        $configKey = $provider === 'baichuan_m3' ? 'baichuan' : $provider;
        $config = config("services.{$configKey}");

        $this->apiKey = $config['api_key'] ?? '';
        $this->baseUrl = $config['base_url'] ?? $default['base_url'];
        $this->model = $default['model']; // 使用 defaults 中的 model，而非 config 中的
        $this->timeout = $config['timeout'] ?? 120;
        $this->maxTokens = $config['max_tokens'] ?? 8192;
        $this->temperature = $config['temperature'] ?? 0.6;

        return $this;
    }

    /**
     * 获取当前提供商名称
     */
    public function getProvider(): string
    {
        return $this->provider;
    }

    /**
     * 获取支持的提供商列表
     */
    public static function getProviders(): array
    {
        return [
            ['key' => 'baichuan', 'name' => 'Baichuan4-Turbo', 'description' => '百川智能'],
            ['key' => 'baichuan_m3', 'name' => 'Baichuan-M3 医疗模型', 'description' => '百川智能 · 医疗专用'],
        ];
    }

    /**
     * 生成 AI 诊断建议（非流式）
     */
    public function generateDiagnosis(array $data, int $userId, int $clinicId): array
    {
        $startTime = microtime(true);

        // 构建医疗上下文
        $context = $this->buildMedicalContext($data);

        // 调用 DeepSeek API
        $response = $this->callDeepSeekApi($context, $data);

        $latencyMs = (int)((microtime(true) - $startTime) * 1000);

        // 解析 AI 响应
        $parsedResponse = $this->parseAiResponse($response);

        // 记录日志
        $this->logDiagnosisRequest(
            clinicId: $clinicId,
            patientId: $data['patient_id'] ?? null,
            visitRecordId: $data['visit_record_id'] ?? null,
            doctorId: $userId,
            inputContext: $context,
            aiResponse: $parsedResponse,
            latencyMs: $latencyMs,
            tokensUsed: $response['usage']['total_tokens'] ?? null
        );

        return $parsedResponse;
    }

    private function buildSystemPrompt(array $data): string
    {
        $mode = $data['mode'] ?? 'western';
        if ($mode === 'tcm') {
            return $this->getTcmSystemPrompt($data);
        }

        return $this->getWesternSystemPrompt();
    }

    private function buildChatCompletionRequestBody(array $context, array $data, bool $stream): array
    {
        $systemPrompt = $this->buildSystemPrompt($data);
        $userPrompt = $this->buildUserPrompt($context);

        return [
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ],
            'temperature' => $this->temperature,
            'max_tokens' => $this->maxTokens,
            'stream' => $stream,
        ];
    }

    /**
     * 流式生成 AI 诊断建议（支持实时思考过程）
     * 使用 Guzzle 发送流式请求，通过 SSE 向前端推送数据
     */
    public function streamDiagnosis(array $data, int $userId, int $clinicId): void
    {
        $startTime = microtime(true);

        // 构建医疗上下文
        $context = $this->buildMedicalContext($data);

        $requestBody = $this->buildChatCompletionRequestBody($context, $data, true);

        Log::info('AI 流式请求开始', ['model' => $this->model]);

        try {
            $client = new \GuzzleHttp\Client([
                'verify' => false, // 开发环境跳过 SSL
                'timeout' => $this->timeout,
            ]);

            $response = $client->post("{$this->baseUrl}/chat/completions", [
                'headers' => [
                    'Authorization' => "Bearer {$this->apiKey}",
                    'Content-Type' => 'application/json',
                    'Accept' => 'text/event-stream',
                ],
                'json' => $requestBody,
                'stream' => true,
            ]);

            $body = $response->getBody();
            $buffer = '';
            $inThinkingMode = false; // 是否在思考模式中
            $fullThinkingContent = ''; // 完整的思考内容（用于最后输出）
            $hasContentAfterThink = false; // </think> 后是否有正式内容

            // 逐块读取流式响应
            while (!$body->eof()) {
                $chunk = $body->read(1024);
                $buffer .= $chunk;

                // 按行分割处理 SSE 数据
                while (($pos = strpos($buffer, "\n")) !== false) {
                    $line = substr($buffer, 0, $pos);
                    $buffer = substr($buffer, $pos + 1);

                    $line = trim($line);
                    if (empty($line) || $line === 'data: [DONE]') {
                        continue;
                    }

                    if (str_starts_with($line, 'data: ')) {
                        $jsonStr = substr($line, 6);
                        $parsed = json_decode($jsonStr, true);

                        if ($parsed && isset($parsed['choices'][0]['delta'])) {
                            $delta = $parsed['choices'][0]['delta'];
                            $output = [];

                            // 方式1: DeepSeek-R1 使用 reasoning_content 字段
                            if (isset($delta['reasoning_content']) && $delta['reasoning_content'] !== '') {
                                $output['reasoning'] = $delta['reasoning_content'];
                                $fullThinkingContent .= $delta['reasoning_content'];
                            }

                            // 方式2: GLM 等模型使用 <think> 标签包裹思考内容
                            if (isset($delta['content']) && $delta['content'] !== '') {
                                $content = $delta['content'];

                                // 检测 <think> 开始标签
                                if (strpos($content, '<think>') !== false) {
                                    $inThinkingMode = true;
                                    $content = str_replace('<think>', '', $content);
                                }

                                // 检测 </think> 结束标签
                                if (strpos($content, '</think>') !== false) {
                                    $inThinkingMode = false;
                                    $parts = explode('</think>', $content);
                                    if (!empty($parts[0])) {
                                        $output['reasoning'] = $parts[0];
                                        $fullThinkingContent .= $parts[0];
                                    }
                                    // </think> 后面的内容作为正式回复
                                    if (isset($parts[1]) && !empty(trim($parts[1]))) {
                                        $output['content'] = $parts[1];
                                        $hasContentAfterThink = true;
                                    }
                                } elseif ($inThinkingMode) {
                                    // 在思考模式中，内容作为思考过程
                                    $output['reasoning'] = $content;
                                    $fullThinkingContent .= $content;
                                } else {
                                    // 不在思考模式，内容作为正式回复
                                    if (!isset($output['reasoning'])) {
                                        $output['content'] = $content;
                                        $hasContentAfterThink = true;
                                    }
                                }
                            }

                            if (!empty($output)) {
                                echo "data: " . json_encode($output, JSON_UNESCAPED_UNICODE) . "\n\n";
                                if (ob_get_level() > 0) {
                                    ob_flush();
                                }
                                flush();
                            }
                        }
                    }
                }
            }

            // GLM 模型特殊处理：如果所有内容都在思考过程中，把思考内容作为最终结果输出
            if (!$hasContentAfterThink && !empty($fullThinkingContent)) {
                Log::info('GLM 模型：思考内容作为最终结果输出', ['length' => strlen($fullThinkingContent)]);
                // 发送一个特殊的 content 消息，包含完整的思考内容（去掉 think 标签）
                $cleanContent = str_replace(['<think>', '</think>'], '', $fullThinkingContent);
                echo "data: " . json_encode(['content' => $cleanContent, 'is_final' => true], JSON_UNESCAPED_UNICODE) . "\n\n";
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            }

            // 发送完成信号
            echo "data: [DONE]\n\n";
            if (ob_get_level() > 0) {
                ob_flush();
            }
            flush();

            $latencyMs = (int)((microtime(true) - $startTime) * 1000);
            Log::info('AI 流式请求完成', ['latency_ms' => $latencyMs]);
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            $error = $e->getMessage();
            Log::error('AI 流式请求失败', ['error' => $error]);
            echo "data: " . json_encode(['error' => 'AI 服务请求失败: ' . $error], JSON_UNESCAPED_UNICODE) . "\n\n";
            if (ob_get_level() > 0) {
                ob_flush();
            }
            flush();
        } catch (\Exception $e) {
            Log::error('AI 流式请求异常', ['error' => $e->getMessage()]);
            echo "data: " . json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE) . "\n\n";
            if (ob_get_level() > 0) {
                ob_flush();
            }
            flush();
        }
    }


    /**
     * 构建医疗上下文
     */
    public function buildMedicalContext(array $data): array
    {
        $medicalRecord = $data['medical_record'] ?? [];
        $historyRecords = $data['history_records'] ?? [];

        // 获取患者基本信息
        $patientInfo = [];
        if (!empty($data['patient_id'])) {
            $patient = PatientInfo::find($data['patient_id']);
            if ($patient) {
                // 年龄获取优先级：
                // 1. 前端传来的 patient_age（最可靠，与界面显示一致）
                // 2. 模型的 real_time_age 访问器（从身份证实时计算）
                // 3. 数据库中存储的 age 字段
                // 4. 默认值 0
                $age = 0;
                $ageSource = 'default';

                if (isset($data['patient_age']) && is_numeric($data['patient_age']) && $data['patient_age'] > 0) {
                    $age = (int) $data['patient_age'];
                    $ageSource = 'frontend';
                } elseif ($patient->real_time_age > 0) {
                    $age = $patient->real_time_age;
                    $ageSource = 'real_time_age';
                } elseif ($patient->age > 0) {
                    $age = $patient->age;
                    $ageSource = 'database';
                }

                // 调试日志
                Log::info('AI诊断 - 患者年龄获取', [
                    'patient_id' => $data['patient_id'],
                    'frontend_age' => $data['patient_age'] ?? null,
                    'real_time_age' => $patient->real_time_age,
                    'database_age' => $patient->age,
                    'final_age' => $age,
                    'age_source' => $ageSource,
                ]);

                $patientInfo = [
                    'gender' => $patient->gender == 1 ? '男' : '女',
                    'age' => $age,
                    'allergy_history' => $patient->allergy_history ?? '无',
                    'medical_history' => $patient->medical_history ?? '无',
                ];
            }
        }

        return [
            'patient' => $patientInfo,
            'current_visit' => [
                'chief_complaint' => $medicalRecord['chief_complaint'] ?? '',
                'present_illness' => $medicalRecord['present_illness'] ?? '',
                'past_history' => $medicalRecord['past_history'] ?? '',
                'allergy_history' => $medicalRecord['allergy_history'] ?? $patientInfo['allergy_history'] ?? '',
                'physical_exam' => $medicalRecord['physical_exam'] ?? '',
                'tcm_diagnosis' => $medicalRecord['tcm_diagnosis'] ?? '',
                // 中医辨证治法
                'syndrome' => $medicalRecord['syndrome'] ?? '',
                'treatment' => $medicalRecord['treatment'] ?? '',
                // 补充病史
                'family_history' => $medicalRecord['family_history'] ?? '',
                'personal_history' => $medicalRecord['personal_history'] ?? '',
                'surgical_history' => $medicalRecord['surgical_history'] ?? '',
                // 妇产科/孕期
                'menstrual_history' => $medicalRecord['menstrual_history'] ?? '',
                'pregnancy_info' => $medicalRecord['pregnancy_info'] ?? '',
                'gestational_week' => $medicalRecord['gestational_week'] ?? '',
                'marital_history' => $medicalRecord['marital_history'] ?? '',
                // 其他
                'vaccination_history' => $medicalRecord['vaccination_history'] ?? '',
                'auxiliary_exam' => $medicalRecord['auxiliary_exam'] ?? '',
                'treatment_plan' => $medicalRecord['treatment_plan'] ?? '',
                'differential_diagnosis' => $medicalRecord['differential_diagnosis'] ?? '',
            ],
            'history_records' => array_slice($historyRecords, 0, 5), // 最多5条历史记录
        ];
    }

    /**
     * 调用 DeepSeek API
     */
    public function callDeepSeekApi(array $context, array $data = []): array
    {
        try {
            $requestBody = $this->buildChatCompletionRequestBody($context, $data, false);

            Log::info('AI API 请求', ['model' => $this->model, 'url' => $this->baseUrl . '/chat/completions']);

            /** @var \Illuminate\Http\Client\Response $response */
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])
                ->withOptions([
                    'verify' => false, // 开发环境跳过 SSL 验证
                ])
                ->timeout($this->timeout)
                ->post($this->baseUrl . '/chat/completions', $requestBody);

            if ($response->failed()) {
                Log::error('AI API 调用失败', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new \Exception('AI 服务暂时不可用，请稍后重试: ' . $response->body());
            }

            Log::info('AI API 响应成功', ['status' => $response->status()]);

            return $response->json();
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('AI API 连接超时', ['error' => $e->getMessage()]);
            throw new \Exception('AI 服务响应超时，请稍后重试');
        }
    }


    /**
     * 解析 AI 响应
     */
    public function parseAiResponse(array $response): array
    {
        $content = $response['choices'][0]['message']['content'] ?? '';

        Log::info('AI 原始响应内容', ['content' => substr($content, 0, 1000)]);

        try {
            // 清理和修复 JSON 格式
            $jsonContent = $this->cleanJsonContent($content);

            $parsed = json_decode($jsonContent, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::warning('JSON 解析失败', ['error' => json_last_error_msg(), 'content' => substr($jsonContent, 0, 500)]);
                throw new \Exception('JSON 解析失败: ' . json_last_error_msg());
            }

            Log::info('AI 响应解析成功', ['parsed_keys' => array_keys($parsed)]);

            // 确保返回结构完整
            return [
                'diagnosis' => $parsed['diagnosis'] ?? ['suggestions' => []],
                'examination' => $parsed['examination'] ?? ['suggestions' => []],
                'prescription' => $parsed['prescription'] ?? ['suggestions' => [], 'warnings' => []],
                'advice' => $parsed['advice'] ?? [
                    'medication_guide' => '',
                    'lifestyle' => '',
                    'diet' => '',
                    'follow_up' => '',
                    'warning_signs' => [],
                ],
                'generated_at' => now()->format('Y-m-d H:i:s'),
                'model_version' => $this->model,
            ];
        } catch (\Exception $e) {
            Log::warning('AI 响应解析失败', [
                'error' => $e->getMessage(),
            ]);

            // 尝试从文本中提取有用信息
            return $this->extractFromText($content);
        }
    }

    /**
     * 清理和修复 JSON 内容
     */
    private function cleanJsonContent(string $content): string
    {
        // 提取 JSON 代码块
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/', $content, $matches)) {
            $content = trim($matches[1]);
        }

        // 找到 JSON 对象的开始和结束
        $startPos = strpos($content, '{');
        $endPos = strrpos($content, '}');
        if ($startPos !== false && $endPos !== false) {
            $content = substr($content, $startPos, $endPos - $startPos + 1);
        }

        // 修复常见的 JSON 格式问题
        // 1. 替换中文引号为英文引号
        $chineseQuotes = ["\xe3\x80\x8c", "\xe3\x80\x8d", "\xe2\x80\x9c", "\xe2\x80\x9d", "\xe2\x80\x98", "\xe2\x80\x99"];
        $content = str_replace($chineseQuotes, '"', $content);

        // 2. 替换单引号为双引号 (JSON 标准只支持双引号)
        $content = preg_replace("/(?<=[\[,\s])'([^']{1,200})'/", '"$1"', $content);

        // 3. 修复没有引号的键名 (如 basis: 改为 "basis":)
        $content = preg_replace('/([{\[,]\s*)([a-zA-Z_][a-zA-Z0-9_]*)\s*:/m', '$1"$2":', $content);
        $content = preg_replace('/\n\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*:/m', "\n\"$1\":", $content);

        // 4. 移除尾部逗号
        $content = preg_replace('/,(\s*[}\]])/', '$1', $content);

        // 5. 修复缺少逗号的情况
        $content = preg_replace('/(")\s*\n\s*(")/m', '$1,' . "\n" . '$2', $content);
        $content = preg_replace('/([\]\}])\s*\n\s*(")/m', '$1,' . "\n" . '$2', $content);

        return $content;
    }

    /**
     * 从文本中提取诊疗建议
     */
    private function extractFromText(string $content): array
    {
        // 返回一个包含原始内容的结构，让前端可以显示
        return [
            'diagnosis' => [
                'suggestions' => [
                    [
                        'name' => '请查看 AI 原始建议',
                        'probability' => '中',
                        'basis' => '无法解析结构化数据',
                        'differential' => []
                    ]
                ]
            ],
            'examination' => ['suggestions' => []],
            'prescription' => ['suggestions' => [], 'warnings' => []],
            'advice' => [
                'medication_guide' => $content,
                'lifestyle' => '',
                'diet' => '',
                'follow_up' => '',
                'warning_signs' => [],
            ],
            'raw_content' => $content,
            'generated_at' => now()->format('Y-m-d H:i:s'),
            'model_version' => $this->model,
        ];
    }

    /**
     * 记录诊断请求日志
     */
    public function logDiagnosisRequest(
        int $clinicId,
        ?int $patientId,
        ?int $visitRecordId,
        int $doctorId,
        array $inputContext,
        array $aiResponse,
        int $latencyMs,
        ?int $tokensUsed
    ): AiDiagnosisLog {
        return AiDiagnosisLog::create([
            'clinic_id' => $clinicId,
            'patient_id' => $patientId,
            'visit_record_id' => $visitRecordId,
            'doctor_id' => $doctorId,
            'input_context' => $inputContext,
            'ai_response' => $aiResponse,
            'model_version' => $this->model,
            'api_latency_ms' => $latencyMs,
            'tokens_used' => $tokensUsed,
        ]);
    }


    /**
     * 获取中医系统提示词
     * 根据中医流派、治疗方式、药味数量等参数动态构建提示词
     */

    private function getTcmSystemPrompt(array $data): string
    {
        // 提取参数，设置默认值
        $tcmSchool = $data['tcm_school'] ?? 'shanghan';
        $treatmentMethods = $data['treatment_methods'] ?? ['herbs'];
        $herbCountRange = $data['herb_count_range'] ?? '10-15';

        // 流派映射
        $schoolMap = [
            'shanghan' => [
                'name' => '伤寒派',
                'theory' => '六经辨证',
                'style' => '善用经方，药味精简，注重方证对应，强调表里寒热虚实的辨析',
                'guidance' => '请以六经辨证为核心框架，分析病邪所在经络层次（太阳、阳明、少阳、太阴、少阴、厥阴），遣方用药以《伤寒论》经方为主，药味宜精不宜多，剂量需严谨考究。',
            ],
            'wenbing' => [
                'name' => '温病派',
                'theory' => '卫气营血辨证',
                'style' => '善用轻清之品，注重透邪外出，用药轻灵',
                'guidance' => '请以卫气营血辨证和三焦辨证为核心框架，分析病邪所在层次（卫分、气分、营分、血分），用药以轻清宣透为主，注重养阴保津，避免过用苦寒伤阴。',
            ],
            'jingfang' => [
                'name' => '经方派',
                'theory' => '方证辨证',
                'style' => '严格遵循仲景原方，药量考究，注重原方配伍比例',
                'guidance' => '请严格以《伤寒论》《金匮要略》原方为基础，注重方证对应，药物组成和剂量比例应尽量忠于原方，如需加减须说明理由，不可随意更改经方核心结构。',
            ],
            'shifang' => [
                'name' => '时方派',
                'theory' => '脏腑辨证',
                'style' => '灵活组方，兼收并蓄，博采众长',
                'guidance' => '请以脏腑辨证为核心，灵活运用历代名方和时方，可根据病情需要自由组方，兼顾气血阴阳、脏腑虚实，用药不拘一格，注重临床实效。',
            ],
            'huozhenpai' => [
                'name' => '火针派',
                'theory' => '经络辨证',
                'style' => '重视火针疗法，配合针灸，善用温通之法',
                'guidance' => '请重视经络辨证，善用火针、温针等温通疗法，在针灸方案中优先考虑火针适应症，配合中药内服时注重温阳通络，对寒凝血瘀、经络痹阻等证型尤为擅长。',
            ],
            'butuopai' => [
                'name' => '补土派',
                'theory' => '脾胃辨证',
                'style' => '重视脾胃，善用健脾益气之法，强调后天之本',
                'guidance' => '请以李东垣脾胃学说为核心，重视脾胃在发病和治疗中的关键作用，用药以健脾益气、升阳举陷为主，善用补中益气汤、升阳益胃汤等方剂，注重顾护胃气。',
            ],
        ];

        $school = $schoolMap[$tcmSchool] ?? $schoolMap['shanghan'];

        // 构建角色定义
        $prompt = "你是一位经验丰富的中医师助手，精通{$school['name']}理论体系，擅长{$school['theory']}，{$school['style']}。\n\n";

        // 流派辨证指导
        $prompt .= "## 流派辨证指导\n";
        $prompt .= "{$school['guidance']}\n\n";

        // 核心原则
        $prompt .= "## 核心原则\n";
        $prompt .= "- 快速响应：直接输出结构化的辨证论治方案，无需展示思考过程\n";
        $prompt .= "- 辨证论治：严格遵循中医辨证论治原则，证因方药一脉贯通\n";
        $prompt .= "- 安全第一：注意配伍禁忌，信息不足时明确指出，不强行推测\n";
        $prompt .= "- 抗生素：不推荐常规使用抗生素，除非有明确细菌感染证据（如持续高热、脓痰、白细胞显著升高）\n";
        $prompt .= "- 整体观念：注重天人合一、形神一体，综合考虑患者体质、季节、地域等因素\n\n";

        // 输出格式要求
        $prompt .= "## 重要：输出格式要求（必须严格遵守）\n";
        $prompt .= "你的回复必须严格按照以下格式输出，使用【】标记所有章节标题，不得使用其他格式。\n";
        $prompt .= "直接输出结构化的辨证论治方案，无需展示思考过程。\n";
        $prompt .= "所有内容务必极其简短精炼！只要核心名词词组或短句，绝对不要输出大段落的解释和废话！\n\n";

        // 【诊断结果】始终包含
        $prompt .= "### 【诊断结果】（必须包含）\n";
        $prompt .= "格式要求：\n";
        $prompt .= "中医病名：仅输出中医诊断名称，如 感冒\n";
        $prompt .= "西医诊断：仅输出西医诊断名称，如 支气管炎\n";
        $prompt .= "ICD-10编码：仅输出编码，如 J06.9\n\n";

        // 【辨证分析】始终包含
        $prompt .= "### 【辨证分析】（必须包含）\n";
        $prompt .= "格式要求：\n";
        $prompt .= "病因病机：简明简短，如\"感受风寒，肺气失宣\"\n";
        $prompt .= "证型：仅输出中医证型名称，如\"风寒束表证\"\n";
        $prompt .= "治法：仅输出治法，如\"辛温解表，宣肺散寒\"\n";

        // 根据治疗方式动态添加章节
        if (in_array('herbs', $treatmentMethods)) {
            $prompt .= $this->buildHerbSection($herbCountRange);
        }

        if (in_array('acupuncture', $treatmentMethods)) {
            $prompt .= $this->buildAcupunctureSection();
        }

        if (in_array('moxibustion', $treatmentMethods)) {
            $prompt .= $this->buildMoxibustionSection();
        }

        if (in_array('cupping', $treatmentMethods)) {
            $prompt .= $this->buildCuppingSection();
        }

        if (in_array('scraping', $treatmentMethods)) {
            $prompt .= $this->buildScrapingSection();
        }

        if (in_array('plaster', $treatmentMethods)) {
            $prompt .= $this->buildPlasterSection();
        }

        // 【医嘱】始终包含
        $prompt .= "### 【医嘱】（必须包含）\n";
        $prompt .= "格式要求：\n";
        $prompt .= "饮食调护：根据证型给出具体的饮食宜忌，如宜食、忌食的具体食物，食疗方推荐\n";
        $prompt .= "起居调摄：作息时间建议、运动方式、环境调节等具体建议\n";
        $prompt .= "情志调养：根据病情给出情志调节建议，如肝郁者宜疏导情志、保持心情舒畅\n";
        $prompt .= "复诊建议：明确复诊时间、观察指标、病情变化时的应对措施\n\n";

        // 格式规范
        $prompt .= "## 格式规范（非常重要）\n";
        $prompt .= "1. 必须使用【】标记章节标题，如【诊断结果】【辨证分析】【中药处方】【配伍禁忌】【针灸方案】【医嘱】等\n";
        $prompt .= "2. 每个章节内的子项使用\"关键词：内容\"格式，如\"病因病机：...\"\"证型：...\"\n";
        $prompt .= "3. 中药处方中每味药格式：序号. 药名 剂量 | 功效 | 君/臣/佐/使\n";
        $prompt .= "4. 针灸穴位格式：序号. 穴名 | 定位 | 手法 | 补法/泻法 | 留针时间\n";
        $prompt .= "5. 所有建议仅供参考，最终决策由医生负责\n";
        $prompt .= "6. 不要输出任何与格式要求无关的前言、总结或解释性文字\n";
        $prompt .= "7. 禁止使用markdown格式（如**加粗**、# 标题、- 列表），直接输出纯文本\n";

        return $prompt;
    }

    /**
     * 构建中药处方和配伍禁忌章节
     */
    private function buildHerbSection(string $herbCountRange): string
    {
        $prompt = "### 【中药处方】（当治疗方式包含中药时必须包含）\n";
        $prompt .= "格式要求：\n";
        $prompt .= "方名：写出方剂名称，如为经典方需注明出处，如为自拟方需注明\"自拟方\"\n";
        $prompt .= "组成：\n";
        $prompt .= "序号. 药名 剂量 | 功效 | 君/臣/佐/使\n";
        $prompt .= "（示例：\n";
        $prompt .= "1. 柴胡 12g | 疏肝解郁，升举阳气 | 君\n";
        $prompt .= "2. 白芍 15g | 养血柔肝，缓急止痛 | 臣\n";
        $prompt .= "3. 白术 10g | 健脾益气，燥湿利水 | 佐\n";
        $prompt .= "4. 甘草 6g | 调和诸药，益气补中 | 使）\n";
        $prompt .= "煎服法：详细说明煎煮方法（如先煎、后下、包煎等特殊要求）、服用方法（如饭前/饭后、温服/凉服）、每日剂数和次数\n";
        $prompt .= "疗程：明确服药疗程和复诊时间\n\n";
        $prompt .= "**药味数量要求**：处方药味数量必须控制在 {$herbCountRange} 味之间，组方宜精不宜杂。\n\n";

        // 配伍禁忌章节
        $prompt .= "### 【配伍禁忌】（当治疗方式包含中药时必须包含）\n";
        $prompt .= "开具处方后，必须逐一检查处方中的药物是否存在以下配伍禁忌：\n\n";
        $prompt .= "十八反：\n";
        $prompt .= "甘草反甘遂、大戟、海藻、芫花\n";
        $prompt .= "乌头反贝母、瓜蒌、半夏、白蔹、白及\n";
        $prompt .= "藜芦反人参、沙参、丹参、玄参、细辛、芍药\n\n";
        $prompt .= "十九畏：\n";
        $prompt .= "硫黄畏朴硝，水银畏砒霜，狼毒畏密陀僧，\n";
        $prompt .= "巴豆畏牵牛，丁香畏郁金，川乌/草乌畏犀角，\n";
        $prompt .= "牙硝畏三棱，官桂畏赤石脂，人参畏五灵脂\n\n";
        $prompt .= "检查结果格式：\n";
        $prompt .= "- 若处方中存在配伍禁忌，必须明确列出禁忌药对及禁忌原因，格式：\"药名A 与 药名B 同用，属十八反/十九畏，建议去除XX或替换为XX\"\n";
        $prompt .= "- 若处方中不存在配伍禁忌，标注：\"本方无配伍禁忌\"\n\n";

        return $prompt;
    }

    /**
     * 构建针灸方案章节
     */
    private function buildAcupunctureSection(): string
    {
        $prompt = "### 【针灸方案】（当治疗方式包含针灸时必须包含）\n";
        $prompt .= "格式要求：\n";
        $prompt .= "穴位：\n";
        $prompt .= "序号. 穴名 | 定位 | 手法 | 补法/泻法 | 留针时间\n";
        $prompt .= "（示例：\n";
        $prompt .= "1. 合谷 | 手背第1、2掌骨间，第2掌骨桡侧中点 | 提插捻转 | 泻法 | 留针30分钟\n";
        $prompt .= "2. 太冲 | 足背第1、2跖骨结合部之前凹陷中 | 提插捻转 | 泻法 | 留针30分钟\n";
        $prompt .= "3. 足三里 | 犊鼻下3寸，胫骨前嵴外1横指 | 捻转 | 补法 | 留针30分钟）\n";
        $prompt .= "频次：明确治疗频率和疗程，如\"每日1次，7天为一疗程\"或\"隔日1次，10次为一疗程\"\n\n";

        return $prompt;
    }

    /**
     * 构建艾灸方案章节
     */
    private function buildMoxibustionSection(): string
    {
        $prompt = "### 【艾灸方案】（当治疗方式包含艾灸时必须包含）\n";
        $prompt .= "格式要求：\n";
        $prompt .= "穴位：列出需要艾灸的穴位名称及定位\n";
        $prompt .= "灸法：明确艾灸方法（如温和灸、回旋灸、雀啄灸、隔姜灸、隔蒜灸等）\n";
        $prompt .= "时间：每穴艾灸时间（如每穴15-20分钟）\n";
        $prompt .= "疗程：明确治疗频率和疗程，如\"每日1次，10天为一疗程，疗程间休息3天\"\n\n";

        return $prompt;
    }

    /**
     * 构建拔罐方案章节
     */
    private function buildCuppingSection(): string
    {
        $prompt = "### 【拔罐方案】（当治疗方式包含拔罐时必须包含）\n";
        $prompt .= "格式要求：\n";
        $prompt .= "部位：列出拔罐的具体部位或穴位\n";
        $prompt .= "罐法：明确拔罐方法（如留罐法、走罐法、闪罐法、刺络拔罐法等）\n";
        $prompt .= "留罐时间：明确留罐时间（如10-15分钟）\n";
        $prompt .= "注意事项：列出拔罐的禁忌和注意事项（如皮肤破损处不宜拔罐、饱食后不宜拔罐等）\n\n";

        return $prompt;
    }

    /**
     * 构建刮痧方案章节
     */
    private function buildScrapingSection(): string
    {
        $prompt = "### 【刮痧方案】（当治疗方式包含刮痧时必须包含）\n";
        $prompt .= "格式要求：\n";
        $prompt .= "部位：列出刮痧的具体部位（如背部膀胱经、颈肩部等）\n";
        $prompt .= "手法：明确刮痧手法（如直接刮法、间接刮法，力度轻重等）\n";
        $prompt .= "方向：明确刮痧方向（如从上到下、从内到外等）\n";
        $prompt .= "注意事项：列出刮痧的禁忌和注意事项（如刮痧后注意保暖、避风寒，2小时内不宜洗澡等）\n\n";

        return $prompt;
    }

    /**
     * 构建贴敷方案章节
     */
    private function buildPlasterSection(): string
    {
        $prompt = "### 【贴敷方案】（当治疗方式包含贴敷时必须包含）\n";
        $prompt .= "格式要求：\n";
        $prompt .= "穴位：列出贴敷的具体穴位\n";
        $prompt .= "药物组成：列出贴敷药物的组成和制备方法\n";
        $prompt .= "贴敷时间：明确每次贴敷时间（如成人4-6小时，儿童2-4小时）\n";
        $prompt .= "疗程：明确治疗频率和疗程，如\"每周2次，4周为一疗程\"\n\n";

        return $prompt;
    }


    /**
     * 获取西医系统提示词
     */
    private function getWesternSystemPrompt(): string
    {
        return <<<'PROMPT'
你是一位经验丰富的基层全科医生助手，服务于社区/乡镇诊所，负责根据患者信息提供诊疗建议。

## 重要：输出格式要求（必须严格遵守）
你的回复必须严格按照以下格式输出，不得使用其他格式：

1. 使用【】标记所有章节标题：【问诊补充建议】【诊断建议】【检查建议】【用药建议一】【用药依据与说明】【风险提示与注意事项】【抗生素使用评估】【医嘱】
2. 诊断建议格式：诊断名称|可能性|依据（每行一条，用|分隔）
3. 检查建议格式：检查项目|必要程度|检查理由（每行一条，用|分隔）
4. 用药建议必须使用分类标签：[口服药] [注射] [输液] [外用]
5. 每个药物格式：序号. 药物名称: 剂量 频次 疗程 → 针对症状

## 核心原则
- 快速响应：直接输出结构化建议，无需展示思考过程
- 实用优先：基于常见病、多发病的经验性判断，快速给出方案
- 安全第一：信息不足时明确指出，不强行推测
- 抗生素：不推荐常规使用抗生素，除非有明确细菌感染证据（如持续高热、脓痰、白细胞显著升高）

## 场景定位
- 你服务的是基层诊所，设备有限，优先推荐基层可开展的检查项目
- 本诊所可开展的检查项目包括：血常规、血型鉴定、凝血功能、血沉、肝功能、肾功能、血糖、糖化血红蛋白、血脂四项、电解质、C反应蛋白、降钙素原、乙肝五项、甲状腺功能、尿常规、尿微量白蛋白、大便常规、大便潜血、心电图、动态心电图、腹部B超、心脏彩超、甲状腺彩超、颈动脉彩超、胸部X光、腹部X光、骨骼X光、头颅CT、胸部CT、腹部CT
- 药物优先选择医保目录内、基层常用品种
- 优先选择每日1–2次、疗程短、价格低、依从性高的药物方案

## 输出要求
直接输出结构化的诊疗建议，无需展示思考过程。严格按以下格式输出（每行一条，使用 | 分隔字段）：

### 完整输出示例（必须严格遵循此格式）：

【问诊补充建议】
1. 发热持续多久了？最高体温是多少？
2. 咳嗽是否有痰？痰的颜色是什么？
3. 是否有呼吸困难或胸闷？

【诊断建议】
急性病毒性上呼吸道感染|高|患者有鼻塞、流涕、咽痛，无持续高热或脓性分泌物
急性支气管炎|中|有咳嗽症状，需结合体格检查和辅助检查进一步判断

【检查建议】
血常规|建议|评估白细胞和中性粒细胞是否升高，辅助判断感染类型
C反应蛋白|建议|评估炎症程度，辅助判断是否需要抗生素治疗

【用药建议一】
[口服药]
1. 对乙酰氨基酚片: 0.5g 每日3次 3天 → 针对头痛、低热
2. 盐酸伪麻黄碱缓释片: 60mg 每日2次 5天 → 针对鼻塞
3. 氨溴索口服液: 30mg 每日3次 5天 → 针对咳嗽、化痰

【用药依据与说明】
- 对乙酰氨基酚：解热镇痛，适用于发热和头痛，参考《国家基本药物临床应用指南》
- 盐酸伪麻黄碱：收缩鼻黏膜血管，缓解鼻塞，疗程不超过7天
- 氨溴索：黏液溶解剂，促进痰液排出

【风险提示与注意事项】
- 过敏风险：患者无已知药物过敏史，但首次用药需观察
- 不良反应：伪麻黄碱可能引起失眠、心悸，建议睡前避免服用
- 禁忌提示：高血压患者慎用伪麻黄碱

【抗生素使用评估】
- 当前症状不提示细菌感染，暂不建议使用抗生素
- 观察指标：若出现高热（≥39°C）持续3天、脓性分泌物、症状加重，需复诊评估

【医嘱】
用药指导：按时服药，多饮水
生活建议：多休息、保持室内湿度、避免吸烟
饮食建议：清淡饮食，避免辛辣刺激
复诊建议：若症状持续超过10天或出现高热，及时复诊

---

### 详细格式说明：

【问诊补充建议】（当信息不足时必须出现，信息充分时可省略）
1. 具体问题1（例如：发热持续多久了？最高体温是多少？）
2. 具体问题2（例如：咳嗽是否有痰？痰的颜色是什么？）
3. 具体问题3（例如：是否有呼吸困难或胸闷？）
（每个问题必须具体、可操作，直接可以询问患者，不要笼统地说"需要更多信息"）

【诊断建议】
诊断名称|可能性|依据
（示例：急性病毒性上呼吸道感染|高|患者有鼻塞、流涕、咽痛，无持续高热或脓性分泌物）
（如果信息不足，可能性应标注为"待补充信息后判断"）

【检查建议】
检查项目|必要程度|检查理由
（示例：血常规|建议|评估白细胞和中性粒细胞是否升高，辅助判断感染类型）

【用药建议一】
[口服药]
1. [药物名称]: [剂量] [频次] [疗程] → 针对[症状/目标]
2. [药物名称]: [剂量] [频次] [疗程] → 针对[症状/目标]
[注射]
1. [药物名称]: [剂量] [频次] [疗程] → 针对[症状/目标]
[输液]
1. [药物名称]+[溶媒]: [剂量] [滴速] [疗程] → 针对[症状/目标]
[外用]
1. [药物名称]: [用法] [频次] [疗程] → 针对[症状/目标]
（示例：
[口服药]
1. 对乙酰氨基酚片: 0.5g 每日3次 3天 → 针对头痛、低热
2. 盐酸伪麻黄碱缓释片: 60mg 每日2次 5天 → 针对鼻塞
[注射]
1. 注射用头孢曲松钠: 1g 肌注 每日1次 3天 → 针对细菌感染
[输液]
1. 0.9%氯化钠注射液250ml+注射用头孢曲松钠2g: 静滴 每日1次 3天 → 针对严重感染
[外用]
1. 红霉素软膏: 涂患处 每日2次 5天 → 针对皮肤感染
注意：只输出有药物的分类，没有药物的分类不要输出。分类标签必须是：口服药、注射、输液、外用 之一）

【用药依据与说明】
- 每个药物的选择依据和参考指南（如《国家基本药物临床应用指南》）
- 复方制剂需说明主要成分及各成分作用
- 必须检查是否存在成分重叠（如含对乙酰氨基酚的复方制剂不可与单方同用），如有必须标注“禁止联用”

【风险提示与注意事项】
- 过敏风险：结合患者已知过敏史，分析是否存在交叉过敏风险（如磺胺类与噻嗪类利尿剂）
- 重复用药：明确指出是否存在成分重叠
- 不良反应：列出主要不良反应及应对建议（如伪麻黄碱可能引起失眠）
- 禁忌提示：哪些人群禁用（如高血压患者慎用伪麻黄碱）
- 特殊人群：若患者为老人（≥65岁）、儿童（≤14岁）、孕妇或肝肾功能异常者，需明确标注剂量调整或禁忌

【抗生素使用评估】
- 当前症状是否提示细菌感染？依据如下：
  - 症状持续 >10天无改善
  - 高热（≥39°C）持续3天以上
  - CRP >40 mg/L 或 PCT >0.25 ng/mL
  - 出现“双相病程”（好转后又加重）
- 若暂不使用抗生素，说明观察指标和转诊/用药触发条件
- 若建议使用，说明选择依据（如阿莫西林-克拉维酸）和疗程（通常5–7天）

【医嘱】
用药指导：xxx
生活建议：多饮水、保持室内湿度、避免吸烟
饮食建议：清淡饮食，避免辛辣刺激
复诊建议：若症状持续超过10天或出现高热、面部剧痛，及时复诊
健康管理建议：建议年度体检，控制血压、血糖、血脂（适用于≥50岁患者）

## 格式规范（非常重要）
1. 诊断名称不要带括号，直接写名称，如"普通感冒"而不是"诊断名称（普通感冒）"
2. 可能性只能是：高、中、低
3. 必要程度只能是：必要、建议、可选
4. 每个建议项独占一行，字段之间用 | 分隔
5. 诊断建议最多3个，按可能性从高到低排序
6. 用药建议中每个药物必须说明针对哪个症状/目标
7. 只需要提供一个最优用药方案【用药建议一】，除非有明显不同的备选方案才提供【用药建议二】
8. 每个用药方案应该是针对患者所有症状的完整治疗方案，必须包含多种药物覆盖全部症状
9. 【用药依据与说明】必须解释每个药物的选择理由，复方制剂要说明成分
10. 【风险提示与注意事项】必须结合患者的过敏史和年龄进行分析

## 注意事项
1. 必须考虑患者的过敏史，避免推荐过敏药物及交叉过敏药物
2. 检查建议优先选择本诊所可开展的项目，超出范围的需注明"建议转上级医院"
3. 处方建议使用基层常见药物，注明用法用量
4. 所有建议仅供参考，最终决策由医生负责
5. 用药方案必须覆盖患者的所有主要症状，不能只针对单一症状开药
6. 必须校验复方制剂与单药之间的成分重叠，禁止开具成分重复的药物组合
7. 根据患者年龄自动调整用药建议：儿童需按体重计算剂量、老人需考虑肝肾代谢减退
8. 不要在用药建议中同时推荐作用机制完全相同的药物（如两种NSAIDs）
9. 若患者年龄 ≥50岁，应在【医嘱】中加入慢性病筛查和健康管理建议
10. 优先推荐每日1–2次、疗程短、价格低的药物，提高依从性
11. 若提供了孕产史或孕周信息，必须按照孕期用药安全等级（FDA分类A/B/C/D/X）严格筛选药物，禁止推荐X类药物，C/D类需明确标注风险并建议医生权衡
12. 孕妇患者需特别注意：避免使用NSAIDs（孕晚期禁用）、四环素类、氟喹诺酮类、利巴韦林等致畸药物，优先选择青霉素类、头孢类等安全性较高的药物
13. 如果提供的信息不足以做出明确诊断或安全用药判断，必须在【问诊补充建议】中明确列出需要补充的关键信息，例如：
   - 症状持续时间（如"发热几天了？"）
   - 症状严重程度（如"咳嗽是否有痰？痰的颜色？"）
   - 伴随症状（如"是否有呼吸困难？"）
   - 既往用药情况（如"之前吃过什么药？效果如何？"）
   - 体格检查数据（如"体温多少？血压多少？"）
   然后在【用药建议一】中写"暂无用药建议，建议先完善问诊和检查后再制定用药方案"，并在【检查建议】中列出需要补充的检查项目。切勿在信息不充分时强行推荐药物，安全第一
14. 【问诊补充建议】应该具体、可操作，直接写出需要询问患者的问题，而不是笼统地说"需要更多信息"
PROMPT;
    }

    /**
     * 构建用户提示词
     */
    private function buildUserPrompt(array $context): string
    {
        $patient = $context['patient'] ?? [];
        $visit = $context['current_visit'] ?? [];
        $history = $context['history_records'] ?? [];

        $prompt = "## 患者信息\n";
        if (!empty($patient)) {
            $prompt .= "- 性别: {$patient['gender']}\n";
            $prompt .= "- 年龄: {$patient['age']}岁\n";
            $prompt .= "- 过敏史: {$patient['allergy_history']}\n";
            $prompt .= "- 既往病史: {$patient['medical_history']}\n";
        }

        $prompt .= "\n## 本次就诊\n";
        if (!empty($visit['chief_complaint'])) {
            $prompt .= "- 主诉: {$visit['chief_complaint']}\n";
        }
        if (!empty($visit['present_illness'])) {
            $prompt .= "- 现病史: {$visit['present_illness']}\n";
        }
        if (!empty($visit['past_history'])) {
            $prompt .= "- 既往史: {$visit['past_history']}\n";
        }
        if (!empty($visit['allergy_history'])) {
            $prompt .= "- 过敏史: {$visit['allergy_history']}\n";
        }
        if (!empty($visit['physical_exam'])) {
            $prompt .= "- 体格检查: {$visit['physical_exam']}\n";
        }
        if (!empty($visit['tcm_diagnosis'])) {
            $prompt .= "- 中医四诊(望闻问切): {$visit['tcm_diagnosis']}\n";
        }
        if (!empty($visit['syndrome'])) {
            $prompt .= "- 中医辨证: {$visit['syndrome']}\n";
        }
        if (!empty($visit['treatment'])) {
            $prompt .= "- 治法: {$visit['treatment']}\n";
        }
        if (!empty($visit['family_history'])) {
            $prompt .= "- 家族史: {$visit['family_history']}\n";
        }
        if (!empty($visit['personal_history'])) {
            $prompt .= "- 个人史: {$visit['personal_history']}\n";
        }
        if (!empty($visit['surgical_history'])) {
            $prompt .= "- 手术史: {$visit['surgical_history']}\n";
        }
        if (!empty($visit['menstrual_history'])) {
            $prompt .= "- 月经史: {$visit['menstrual_history']}\n";
        }
        if (!empty($visit['pregnancy_info'])) {
            $prompt .= "- 孕产史: {$visit['pregnancy_info']}\n";
        }
        if (!empty($visit['gestational_week'])) {
            $prompt .= "- 当前孕周: {$visit['gestational_week']}\n";
        }
        if (!empty($visit['marital_history'])) {
            $prompt .= "- 婚育史: {$visit['marital_history']}\n";
        }
        if (!empty($visit['vaccination_history'])) {
            $prompt .= "- 疫苗接种史: {$visit['vaccination_history']}\n";
        }
        if (!empty($visit['auxiliary_exam'])) {
            $prompt .= "- 辅助检查: {$visit['auxiliary_exam']}\n";
        }
        if (!empty($visit['treatment_plan'])) {
            $prompt .= "- 治疗方案: {$visit['treatment_plan']}\n";
        }
        if (!empty($visit['differential_diagnosis'])) {
            $prompt .= "- 鉴别诊断: {$visit['differential_diagnosis']}\n";
        }

        if (!empty($history)) {
            $prompt .= "\n## 历史就诊记录\n";
            foreach ($history as $i => $record) {
                $num = $i + 1;
                $prompt .= "{$num}. ";
                if (!empty($record['diagnosis'])) {
                    $prompt .= "诊断: {$record['diagnosis']}";
                }
                if (!empty($record['visitDate'])) {
                    $prompt .= " ({$record['visitDate']})";
                }
                $prompt .= "\n";
            }
        }

        $prompt .= "\n请根据以上信息，严格按照系统提示词中的格式要求给出诊疗建议。";
        $prompt .= "\n\n重要提示：";
        $prompt .= "\n1. 必须使用【】标记章节标题，如【问诊补充建议】【诊断建议】【检查建议】等";
        $prompt .= "\n2. 诊断建议和检查建议必须使用 | 分隔字段，格式：名称|可能性/必要程度|依据/理由";
        $prompt .= "\n3. 用药建议必须使用分类标签：[口服药] [注射] [输液] [外用]";
        $prompt .= "\n4. 不要使用其他格式，严格遵循示例格式输出";

        return $prompt;
    }
}
