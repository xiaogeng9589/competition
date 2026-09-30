<?php

namespace App\Http\Controllers\Drug;
use App\Http\Controllers\Controller;

use App\Filters\DrugCategoryFilter;
use App\Models\Drug\DrugCategory;
use Illuminate\Http\Request;
use Exception;

class DrugCategoryController extends Controller
{
    /**
     * 分类列表
     */
    public function index(Request $request)
    {
        try {
            // 优化：如果是为了获取下拉选项（scope=options），只返回必要字段
            if ($request->input('scope') === 'options') {
                $categories = DrugCategory::query()
                    ->select(['id', 'name', 'parent_id', 'status'])
                    ->when($request->has('clinic_id'), function ($q) use ($request) {
                        $q->where('clinic_id', $request->input('clinic_id'));
                    })
                    ->when($request->has('status'), function ($q) use ($request) {
                        $q->where('status', $request->input('status'));
                    })
                    ->orderBy('sort', 'asc')
                    ->get();
                    
                return $this->success('获取成功', $this->buildTree($categories));
            }

            $query = DrugCategory::query();
            
            // 应用过滤器
            $filter = new DrugCategoryFilter($query, $request);
            $query = $filter->apply();

            // 是否分页
            if ($request->has('page_size')) {
                $pageSize = (int) $request->input('page_size', 15);
                $categories = $query->with('parent')->orderBy('sort', 'asc')->get();
                
                // 在内存中构建树形结构
                $treeData = $this->buildTree($categories);
                
                // 如果需要分页，这里可能需要特殊处理，但通常树形数据要么全量返回，要么只返回顶级节点
                // 这里我们假设全量返回给前端，前端做展示，或者只返回顶级节点的分页
                // 为了保持简单和前端兼容，我们这里全量返回，不使用数据库分页
                // 如果必须分页，可以只对顶级节点分页，然后加载子节点
                
                // 方案：获取所有数据构建树，然后手动分页（针对顶级节点）
                // 但考虑到分类数据量通常不大，直接返回全量树可能更好
                // 如果前端非要分页格式，我们可以包装一下
                
                // 如果前端传递了 page_size，说明前端组件可能期望分页格式
                // 但 Element Plus 的 Table 树形模式通常是一次性加载或懒加载
                // 之前的代码是直接分页返回平铺数据，导致父子关系显示问题
                // 现在的需求是"表格显示树形结构"
                
                // 尝试1：返回顶级节点的分页，并携带子节点
                // 重置查询，只查顶级节点
                $topLevelQuery = clone $query;
                // 注意：这里的 $query 已经被 filter apply 过了，可能包含 name 搜索等
                // 如果有搜索条件，通常不显示树形，而是平铺显示匹配项
                
                $hasSearch = $request->has('name') || $request->has('code');
                
                if ($hasSearch) {
                    // 有搜索条件时，平铺展示，不显示树形（或者显示匹配项及其父级）
                    $data = $query->with('parent')->orderBy('sort', 'asc')->paginate($pageSize);
                    return $this->success('获取成功', [
                        'list' => $data->items(),
                        'total' => $data->total()
                    ]);
                } else {
                    // 无搜索条件，显示树形结构
                    // 获取所有数据构建树
                    $query->with('parent'); // 确保父级关联加载
                    $categories = $query->orderBy('sort', 'asc')->get();
                        
                    $tree = $this->buildTree($categories);
                    
                    // 手动对树形数据进行分页
                    $page = (int) $request->input('page', 1);
                    $total = count($tree);
                    $offset = ($page - 1) * $pageSize;
                    $items = array_slice($tree, $offset, $pageSize);
                    
                    return $this->success('获取成功', [
                        'list' => $items,
                        'total' => $total
                    ]);
                }
            }

            // 不分页，返回树形结构
            $categories = $query->orderBy('sort', 'asc')->get();
            
            return $this->success('获取成功', $this->buildTree($categories));
        } catch (Exception $e) {
            return $this->error('获取失败：' . $e->getMessage(), [], 500, 500);
        }
    }

    /**
     * 创建分类
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'clinic_id' => 'required|exists:clinic_infos,id',
                'parent_id' => 'nullable|integer',
                'name' => 'required|string|max:50',
                'code' => 'required|string|max:30|unique:drug_categories,code',
                'description' => 'nullable|string',
                'sort' => 'nullable|integer',
                'status' => 'nullable|integer|in:0,1'
            ]);

            // 如果 parent_id 为 0，设置为 null（表示根分类）
            if (isset($validated['parent_id']) && $validated['parent_id'] == 0) {
                $validated['parent_id'] = null;
            }

            // 如果 parent_id 不为空，验证父分类是否存在
            if (!empty($validated['parent_id'])) {
                $parentExists = DrugCategory::where('id', $validated['parent_id'])
                    ->where('clinic_id', $validated['clinic_id'])
                    ->exists();
                
                if (!$parentExists) {
                    return $this->error('父分类不存在或不属于该诊所');
                }
            }

            $category = DrugCategory::create($validated);

            return $this->created('创建成功', $category->toArray());
        } catch (Exception $e) {
            return $this->error('创建失败：' . $e->getMessage());
        }
    }

    /**
     * 更新分类
     */
    public function update(Request $request, $id)
    {
        try {
            $category = DrugCategory::findOrFail($id);

            $validated = $request->validate([
                'parent_id' => 'nullable|integer',
                'name' => 'nullable|string|max:50',
                'code' => 'nullable|string|max:30|unique:drug_categories,code,' . $id,
                'description' => 'nullable|string',
                'sort' => 'nullable|integer',
                'status' => 'nullable|integer|in:0,1'
            ]);

            // 如果 parent_id 为 0，设置为 null（表示根分类）
            if (isset($validated['parent_id']) && $validated['parent_id'] == 0) {
                $validated['parent_id'] = null;
            }

            // 如果 parent_id 不为空，验证父分类是否存在且不能是自己
            if (!empty($validated['parent_id'])) {
                if ($validated['parent_id'] == $id) {
                    return $this->error('父分类不能是自己');
                }

                // 检查是否构成循环（父分类不能是当前分类的子孙节点）
                if ($this->isDescendant($id, $validated['parent_id'])) {
                    return $this->error('父分类不能是该分类的子分类，这会构成循环');
                }
                
                $parentExists = DrugCategory::where('id', $validated['parent_id'])
                    ->where('clinic_id', $category->clinic_id)
                    ->exists();
                
                if (!$parentExists) {
                    return $this->error('父分类不存在或不属于该诊所');
                }
            }

            $category->update($validated);

            return $this->success('更新成功', $category->toArray());
        } catch (Exception $e) {
            return $this->error('更新失败：' . $e->getMessage());
        }
    }

    /**
     * 删除分类
     */
    public function destroy($id)
    {
        try {
            $category = DrugCategory::findOrFail($id);

            // 检查是否有子分类
            if ($category->children()->count() > 0) {
                return $this->error('该分类下有子分类，无法删除');
            }

            // 检查是否有药品
            if ($category->drugs()->count() > 0) {
                return $this->error('该分类下有药品，无法删除');
            }

            $category->delete();

            return $this->success('删除成功');
        } catch (Exception $e) {
            return $this->error('删除失败：' . $e->getMessage());
        }
    }

    /**
     * 批量启用/禁用
     */
    public function batchToggleStatus(Request $request)
    {
        try {
            $validated = $request->validate([
                'ids' => 'required|array',
                'ids.*' => 'exists:drug_categories,id',
                'status' => 'required|integer|in:0,1'
            ]);

            DrugCategory::whereIn('id', $validated['ids'])
                ->update(['status' => $validated['status']]);

            return $this->success('操作成功');
        } catch (Exception $e) {
            return $this->error('操作失败：' . $e->getMessage());
        }
    }

    /**
     * 检查是否为子孙节点（防止循环引用）
     */
    private function isDescendant($currentId, $targetParentId)
    {
        // 查找当前分类的所有直接子分类ID
        $childrenIds = DrugCategory::where('parent_id', $currentId)->pluck('id')->toArray();
        
        // 如果目标父级ID在直接子分类中，说明构成了循环
        if (in_array($targetParentId, $childrenIds)) {
            return true;
        }
        
        // 递归检查每个子分类
        foreach ($childrenIds as $childId) {
            if ($this->isDescendant($childId, $targetParentId)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * 构建树形结构
     */
    private function buildTree($categories, $parentId = null)
    {
        $tree = [];
        
        foreach ($categories as $category) {
            if ($category->parent_id == $parentId) {
                $node = $category->toArray();
                $node['children'] = $this->buildTree($categories, $category->id);
                $tree[] = $node;
            }
        }
        
        return $tree;
    }
}
