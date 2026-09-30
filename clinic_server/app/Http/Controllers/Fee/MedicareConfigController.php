<?php

namespace App\Http\Controllers\Fee;
use App\Http\Controllers\Controller;

use App\Models\Fee\MedicareConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\Workspace\WorkspaceService;
use App\Support\Workspace\WorkspaceContext;

class MedicareConfigController extends Controller
{
    private function clinicId(Request $request): int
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
     * 获取当前诊所的医保配置
     */
    public function getConfig(Request $request): JsonResponse
    {
        $clinicId = $this->clinicId($request);

        $config = MedicareConfig::where('clinic_id', $clinicId)->first();

        if (!$config) {
            // 返回空模板，方便前端渲染表单
            return $this->success('暂未配置医保信息', [
                'clinic_id' => $clinicId,
                'is_enabled' => 0,
                'sp_appid' => '',
                'sp_mchid' => '',
                'sub_appid' => '',
                'sub_mchid' => '',
                'serial_no' => '',
                'fixmedins_code' => '',
                'insuplc_admdvs' => '',
                'medicare_org_id' => '',
                'notify_url' => '',
                'env' => 'sandbox',
                'has_api_key' => false,
                'has_private_key' => false,
                'masked_api_key' => null,
                'masked_private_key' => null,
            ]);
        }

        $data = $config->toArray();
        $data['has_api_key'] = !empty($config->api_key_v3);
        $data['has_private_key'] = !empty($config->private_key);
        $data['masked_api_key'] = $config->masked_api_key;
        $data['masked_private_key'] = $config->masked_private_key;

        return $this->success('获取医保配置成功', $data);
    }

    /**
     * 保存/更新医保配置
     */
    public function saveConfig(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'clinic_id' => 'required|integer|exists:clinic_infos,id',
            'is_enabled' => 'required|integer|in:0,1',
            'sp_appid' => 'nullable|string|max:32',
            'sp_mchid' => 'nullable|string|max:32',
            'sub_appid' => 'nullable|string|max:32',
            'sub_mchid' => 'nullable|string|max:32',
            'api_key_v3' => 'nullable|string|max:64',
            'serial_no' => 'nullable|string|max:64',
            'private_key' => 'nullable|string',
            'fixmedins_code' => 'nullable|string|max:50',
            'insuplc_admdvs' => 'nullable|string|max:10',
            'medicare_org_id' => 'nullable|string|max:50',
            'notify_url' => 'nullable|string|max:255',
            'env' => 'nullable|string|in:sandbox,production',
        ]);

        $validated['clinic_id'] = $this->clinicId($request);

        DB::beginTransaction();
        try {
            $config = MedicareConfig::where('clinic_id', $validated['clinic_id'])->first();

            // 构建更新数据，敏感字段为空则不覆盖
            $updateData = collect($validated)
                ->except(['api_key_v3', 'private_key'])
                ->toArray();

            // 仅在前端明确传入了非空新值时才更新敏感字段
            if (!empty($validated['api_key_v3'])) {
                $updateData['api_key_v3'] = $validated['api_key_v3'];
            }
            if (!empty($validated['private_key'])) {
                $updateData['private_key'] = $validated['private_key'];
            }

            if ($config) {
                $config->update($updateData);
            } else {
                $config = MedicareConfig::create($updateData);
            }

            DB::commit();

            $data = $config->fresh()->toArray();
            $data['has_api_key'] = !empty($config->api_key_v3);
            $data['has_private_key'] = !empty($config->private_key);
            $data['masked_api_key'] = $config->masked_api_key;
            $data['masked_private_key'] = $config->masked_private_key;

            return $this->success('医保配置保存成功', $data);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error('保存医保配置失败：' . $e->getMessage());
        }
    }

    /**
     * 测试医保连通性（预留接口）
     */
    public function testConnection(Request $request): JsonResponse
    {
        $clinicId = $this->clinicId($request);

        $config = MedicareConfig::where('clinic_id', $clinicId)->first();

        if (!$config || !$config->is_enabled) {
            return $this->error('请先启用并保存医保配置');
        }

        // 检查必要参数是否齐全
        $requiredFields = ['sp_mchid', 'sub_mchid', 'api_key_v3', 'serial_no', 'private_key', 'fixmedins_code'];
        $missing = [];
        foreach ($requiredFields as $field) {
            if (empty($config->$field)) {
                $missing[] = $field;
            }
        }

        if (!empty($missing)) {
            return $this->error('以下配置项尚未填写：' . implode(', ', $missing));
        }

        // TODO: 实际调用服务商健康检查接口
        // 目前返回模拟结果
        return $this->success('连通性测试成功（模拟）', [
            'status' => 'ok',
            'env' => $config->env,
            'message' => '所有配置参数已就绪，可正式接入后进行真实连通测试',
        ]);
    }
}
