<?php

namespace App\Http\Controllers\System;
use App\Http\Controllers\Controller;

use App\Models\System\Config;
use App\Http\Requests\GetConfigListRequest;
use App\Http\Requests\SetConfigRequest;
use App\Http\Requests\DeleteConfigRequest;
use App\Filters\GetConfigListFilter;
use Illuminate\Http\JsonResponse;
use App\Services\Workspace\WorkspaceService;
use App\Support\Workspace\WorkspaceContext;

class ConfigController extends Controller
{
    private function assertOrganizationClinic(int $clinicId): void
    {
        app(WorkspaceService::class)->assertClinicBelongsToOrganization(
            $clinicId,
            app(WorkspaceContext::class)->organizationId
        );
    }

    /**
     * 获取系统参数列表
     * @param GetConfigListRequest $request
     * @return JsonResponse
     */
    public function getConfigList(GetConfigListRequest $request): JsonResponse
    {
        // 获取验证后的数据
        $validated = $request->validated();

        // 使用过滤器构建查询条件
        $query = Config::filter(new GetConfigListFilter(Config::query(), $request->all()));

        $clinicId = (int) ($validated['clinic_id'] ?? 0);
        if ($clinicId > 0) {
            $this->assertOrganizationClinic($clinicId);
            $query->where('clinic_id', $clinicId);
        } else {
            $query->whereIn('clinic_id', function ($clinicQuery) {
                $clinicQuery->select('id')
                    ->from('clinic_infos')
                    ->where('organization_id', app(WorkspaceContext::class)->organizationId)
                    ->whereNull('deleted_at');
            });
        }

        // 分页查询
        $configs = $query->orderBy('key')
            ->paginate($request->input('size', 20));

        return $this->paginateData($configs, '获取参数列表成功');
    }

    /**
     * 设置系统参数
     * @param SetConfigRequest $request
     * @return JsonResponse
     */
    public function setConfig(SetConfigRequest $request): JsonResponse
    {
        // 获取验证后的数据
        $validated = $request->validated();

        $clinicId = (int) ($validated['clinic_id'] ?? 0);
        if ($clinicId <= 0) {
            return $this->error('请选择要配置的诊所', [], 42210, 422);
        }
        $this->assertOrganizationClinic($clinicId);
        $validated['clinic_id'] = $clinicId;

        // 创建或更新参数
        $config = Config::updateOrCreate(
            [
                'key' => $validated['key'],
                'clinic_id' => $validated['clinic_id'] ?? null,
            ],
            [
                'value' => $validated['value'],
                'description' => $validated['description'] ?? null,
            ]
        );

        return $this->success('参数设置成功', $config->toArray());
    }

    /**
     * 删除系统参数
     * @param DeleteConfigRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function deleteConfig(DeleteConfigRequest $request, int $id): JsonResponse
    {
        // 查找参数
        $config = Config::find($id);
        if (!$config) {
            return $this->error('参数不存在', [], 404);
        }

        if (! $config->clinic_id) {
            return $this->error('总部工作空间不能删除平台全局参数', [], 40313, 403);
        }
        $this->assertOrganizationClinic((int) $config->clinic_id);

        // 删除参数
        $config->delete();

        return $this->success('参数删除成功');
    }
}
