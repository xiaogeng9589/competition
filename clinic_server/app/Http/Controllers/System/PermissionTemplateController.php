<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\System\PermissionTemplate;
use App\Models\System\PermissionTemplateItem;
use App\Models\System\Permission;
use Illuminate\Http\Request;

class PermissionTemplateController extends Controller
{
    public function index(Request $request)
    {
        $query = PermissionTemplate::query();

        if ($request->has('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('code', 'like', "%{$keyword}%");
            });
        }

        $templates = $query->orderBy('id', 'desc')->get();

        return $this->success('获取权限模板列表成功', $templates->toArray());
    }

    public function show(int $id)
    {
        $template = PermissionTemplate::with('permissions')->find($id);

        if (!$template) {
            return $this->error('权限模板不存在', [], 50000);
        }

        return $this->success('获取权限模板成功', $template->toArray());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'code' => 'nullable|string|max:100|unique:permission_templates,code',
            'description' => 'nullable|string|max:200',
            'perm_ids' => 'required|array',
            'perm_ids.*' => 'integer|exists:permissions,id'
        ], [], [
            'name' => '模板名称',
            'code' => '模板编码',
            'description' => '模板描述',
            'perm_ids' => '权限ID列表'
        ]);

        $template = PermissionTemplate::create([
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'description' => $validated['description'] ?? '',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $items = [];
        foreach ($validated['perm_ids'] as $permId) {
            $items[] = [
                'template_id' => $template->id,
                'perm_id' => $permId,
                'created_at' => now(),
                'updated_at' => now()
            ];
        }
        PermissionTemplateItem::insert($items);

        return $this->created('创建权限模板成功', $template->toArray());
    }

    public function update(Request $request, int $id)
    {
        $template = PermissionTemplate::find($id);
        if (!$template) {
            return $this->error('权限模板不存在', [], 50000);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'code' => 'nullable|string|max:100|unique:permission_templates,code,' . $id,
            'description' => 'nullable|string|max:200',
            'perm_ids' => 'required|array',
            'perm_ids.*' => 'integer|exists:permissions,id'
        ], [], [
            'name' => '模板名称',
            'code' => '模板编码',
            'description' => '模板描述',
            'perm_ids' => '权限ID列表'
        ]);

        $template->update([
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'description' => $validated['description'] ?? '',
            'updated_at' => now()
        ]);

        PermissionTemplateItem::where('template_id', $id)->delete();

        $items = [];
        foreach ($validated['perm_ids'] as $permId) {
            $items[] = [
                'template_id' => $template->id,
                'perm_id' => $permId,
                'created_at' => now(),
                'updated_at' => now()
            ];
        }
        PermissionTemplateItem::insert($items);

        return $this->success('更新权限模板成功', $template->toArray());
    }

    public function destroy(int $id)
    {
        $template = PermissionTemplate::find($id);
        if (!$template) {
            return $this->error('权限模板不存在', [], 50000);
        }

        PermissionTemplateItem::where('template_id', $id)->delete();
        $template->delete();

        return $this->success('删除权限模板成功');
    }

    public function getTemplatePermissions(int $id)
    {
        $template = PermissionTemplate::with('permissions')->find($id);

        if (!$template) {
            return $this->error('权限模板不存在', [], 50000);
        }

        $permIds = $template->permissions->pluck('id')->toArray();

        return $this->success('获取模板权限成功', ['perm_ids' => $permIds]);
    }
}
