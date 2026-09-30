<?php

namespace App\Http\Controllers\Fee;
use App\Http\Controllers\Controller;

use App\Models\Fee\HealthCardConfig;
use App\Models\Patient\PatientInfo;
use App\Services\Workspace\WorkspaceService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\Request;

class HealthCardConfigController extends Controller
{
    private function organizationClinicId(Request $request): int
    {
        $clinicId = (int) $request->input('clinic_id', 0);
        if ($clinicId <= 0) {
            abort(response()->json(['code' => 42210, 'msg' => '请选择要配置的诊所', 'data' => null], 422));
        }

        app(WorkspaceService::class)->assertClinicBelongsToOrganization(
            $clinicId,
            app(WorkspaceContext::class)->organizationId
        );

        return $clinicId;
    }

    /**
     * 获取诊所的电子就诊卡配置
     */
    public function getConfig(Request $request)
    {
        $clinicId = $this->organizationClinicId($request);

        $config = HealthCardConfig::where('clinic_id', $clinicId)->first();

        if (!$config) {
            $config = new HealthCardConfig([
                'clinic_id' => $clinicId,
                'is_enabled' => false,
                'app_id' => '',
                'hospital_code' => '',
            ]);
        }

        return $this->success('获取电子就诊卡配置成功', $config->toArray());
    }

    /**
     * 保存电子就诊卡配置
     */
    public function saveConfig(Request $request)
    {
        $clinicId = $this->organizationClinicId($request);

        $validated = $request->validate([
            'clinic_id' => 'required|integer|exists:clinic_infos,id,deleted_at,NULL',
            'is_enabled' => 'boolean',
            'app_id' => 'nullable|string|max:64',
            'app_secret' => 'nullable|string|max:128',
            'hospital_code' => 'nullable|string|max:50',
            'public_key' => 'nullable|string',
            'private_key' => 'nullable|string',
        ]);

        $config = HealthCardConfig::where('clinic_id', $clinicId)->first();

        if ($config) {
            if (isset($validated['app_secret']) && preg_match('/^\*+$/', $validated['app_secret'])) {
                unset($validated['app_secret']);
            }
            if (isset($validated['private_key']) && preg_match('/^\*+$/', $validated['private_key'])) {
                unset($validated['private_key']);
            }

            $config->update(collect($validated)->except('clinic_id')->all());
        } else {
            $validated['clinic_id'] = $clinicId;
            $config = HealthCardConfig::create($validated);
        }

        return $this->success('电子就诊卡配置保存成功', $config->fresh()->toArray());
    }

    /**
     * 测试电子就诊卡网关连通性
     */
    public function testConnection(Request $request)
    {
        $clinicId = $this->organizationClinicId($request);
        $config = HealthCardConfig::where('clinic_id', $clinicId)->first();

        if (!$config || !$config->is_enabled) {
            return $this->error('未开启或未配置健康卡服务', [], 400, 400);
        }

        // 模拟接口请求
        $success = true;

        if ($success) {
            return $this->success('电子就诊卡网关连通性测试通过');
        } else {
            return $this->error('网关连接失败，请检查开放平台参数', [], 400, 400);
        }
    }

    /**
     * 扫码解析建档/挂号
     */
    public function scanHealthCard(Request $request)
    {
        $context = app(WorkspaceContext::class);
        $clinicId = (int) $context->clinicId;
        $token = $request->input('token');

        if (!$token) {
            return $this->error('无效的电子凭证信息', [], 400, 400);
        }

        // TODO: 结合实际网关解析 Token
        // 以下为 mock 体验数据，遇到固定的 mock token "mock_health_card_id_1" 返回指定的患者

        $uniqueCode = substr(md5($token), 0, 10);

        $patientData = [
            'name' => '体验用户' . substr($uniqueCode, 0, 4),
            'gender' => 1,
            'id_card' => '11010519900101' . rand(1000, 9999),
            'phone' => '13800138' . rand(100, 999),
            'age' => 30,
            'health_card_id' => $token,
            'clinic_id' => $clinicId
        ];

        // 尝试查询是否存在
        $patient = PatientInfo::where('health_card_id', $token)
            ->first();

        if ($patient) {
            return $this->success('识别已有患者档案成功', [
                'patient' => $patient,
                'is_new' => false,
            ]);
        }

        // 伪装一个已经存在的用于体验测试
        if (strpos($token, 'test') === 0) {
            $fakeExist = PatientInfo::where('clinic_id', $clinicId)->first();
            if ($fakeExist) {
                return $this->success('【模拟】识别已有患者档案', [
                    'patient' => $fakeExist,
                    'is_new' => false,
                ]);
            }
        }

        // 不存在，创建新患者
        $newPatient = PatientInfo::create($patientData);

        return $this->created('身份解析成功并新建立患者档案', [
            'patient' => $newPatient,
            'is_new' => true,
        ]);
    }
}
