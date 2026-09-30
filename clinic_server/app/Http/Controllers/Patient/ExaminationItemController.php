<?php

namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;

use App\Models\Patient\ExaminationItem;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ExaminationItemController extends Controller
{
    /**
     * 获取检查项目列表
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        $user = $request->user('sanctum');

        $query = ExaminationItem::query();

        // 获取全局项目和本诊所项目
        if (!$user->isSuperAdmin()) {
            $query->where(function ($q) use ($user) {
                $q->whereNull('clinic_id')
                  ->orWhere('clinic_id', $user->clinic_id);
            });
        }

        // 只获取启用的项目
        $query->where('status', 1);

        // 按类型筛选
        if ($request->has('type')) {
            $query->where('type', $request->input('type'));
        }

        // 按分类筛选
        if ($request->has('category')) {
            $query->where('category', $request->input('category'));
        }

        // 关键词搜索
        if ($request->has('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('code', 'like', "%{$keyword}%");
            });
        }

        // 排序
        $query->orderBy('sort', 'asc')->orderBy('id', 'asc');

        // 分页
        $items = $query->paginate($request->input('size', 100));

        return $this->paginateData($items, '获取检查项目列表成功');
    }

    /**
     * 创建检查项目
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request)
    {
        $user = $request->user('sanctum');

        // 只有管理员可以创建
        if (!$user->isSuperAdmin() && !$user->isClinicAdmin()) {
            return $this->error('无权限创建检查项目', [], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:50',
            'type' => 'required|in:检验,检查,影像',
            'category' => 'nullable|string|max:50',
            'price' => 'required|numeric|min:0',
            'unit' => 'nullable|string|max:20',
            'description' => 'nullable|string',
            'reference_range' => 'nullable|string',
            'sort' => 'nullable|integer',
        ]);

        // 诊所管理员只能创建本诊所的项目
        $validated['clinic_id'] = $user->isSuperAdmin() ? null : $user->clinic_id;
        $validated['status'] = 1;

        $item = ExaminationItem::create($validated);

        return $this->created('检查项目创建成功', $item->toArray());
    }

    /**
     * 更新检查项目
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(Request $request, int $id)
    {
        $user = $request->user('sanctum');

        $item = ExaminationItem::find($id);
        if (!$item) {
            return $this->error('检查项目不存在', [], 404);
        }

        // 权限检查
        if (!$user->isSuperAdmin()) {
            if ($item->clinic_id === null) {
                return $this->error('无权限修改全局检查项目', [], 403);
            }
            if ($item->clinic_id !== $user->clinic_id) {
                return $this->error('无权限修改其他诊所的检查项目', [], 403);
            }
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:100',
            'code' => 'nullable|string|max:50',
            'type' => 'sometimes|in:检验,检查,影像',
            'category' => 'nullable|string|max:50',
            'price' => 'sometimes|numeric|min:0',
            'unit' => 'nullable|string|max:20',
            'description' => 'nullable|string',
            'reference_range' => 'nullable|string',
            'status' => 'sometimes|in:0,1',
            'sort' => 'nullable|integer',
        ]);

        $item->update($validated);

        return $this->success('检查项目更新成功', $item->toArray());
    }

    /**
     * 删除检查项目
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(Request $request, int $id)
    {
        $user = $request->user('sanctum');

        $item = ExaminationItem::find($id);
        if (!$item) {
            return $this->error('检查项目不存在', [], 404);
        }

        // 权限检查
        if (!$user->isSuperAdmin()) {
            if ($item->clinic_id === null) {
                return $this->error('无权限删除全局检查项目', [], 403);
            }
            if ($item->clinic_id !== $user->clinic_id) {
                return $this->error('无权限删除其他诊所的检查项目', [], 403);
            }
        }

        $item->delete();

        return $this->success('检查项目删除成功');
    }

    /**
     * 获取检查项目分类列表
     * @param Request $request
     * @return JsonResponse
     */
    public function categories(Request $request)
    {
        $user = $request->user('sanctum');

        $query = ExaminationItem::query()
            ->select('category')
            ->whereNotNull('category')
            ->where('status', 1);

        if (!$user->isSuperAdmin()) {
            $query->where(function ($q) use ($user) {
                $q->whereNull('clinic_id')
                  ->orWhere('clinic_id', $user->clinic_id);
            });
        }

        $categories = $query->distinct()->pluck('category');

        return $this->success('获取分类列表成功', $categories->toArray());
    }
}
