<?php

namespace App\Http\Controllers\Drug;
use App\Http\Controllers\Controller;

use App\Models\Drug\Medicine;
use App\Http\Requests\StoreMedicineRequest;
use App\Imports\MedicineInsuranceImport;
use App\Filters\MedicineFilter;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class MedicineController extends Controller
{
    /**
     * 药品档案列表（分页 + 条件搜索）
     */
    public function index(Request $request): JsonResponse
    {
        $query = Medicine::filter(new MedicineFilter(Medicine::query(), $request->all()));

        $query->with('department')->orderBy('created_at', 'desc');

        $data = $query->paginate($request->input('size', 20));

        return $this->paginateData($data, '获取药品档案列表成功');
    }

    /**
     * 药品档案详情
     */
    public function show(int $id): JsonResponse
    {
        $medicine = Medicine::with('department')->find($id);

        if (!$medicine) {
            return $this->error('药品档案不存在', [], 404);
        }

        return $this->success('获取药品档案详情成功', $medicine->toArray());
    }

    /**
     * 新增药品档案
     */
    public function store(StoreMedicineRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // 自动生成商品编码（如果未提供）
        if (empty($validated['drug_code'])) {
            $validated['drug_code'] = $this->generateDrugCode();
        }

        $medicine = Medicine::create($validated);

        return $this->created('药品档案创建成功', $medicine->toArray());
    }

    /**
     * 更新药品档案
     */
    public function update(StoreMedicineRequest $request, int $id): JsonResponse
    {
        $medicine = Medicine::find($id);

        if (!$medicine) {
            return $this->error('药品档案不存在', [], 404);
        }

        $validated = $request->validated();
        $medicine->update($validated);

        return $this->success('药品档案更新成功', $medicine->fresh()->toArray());
    }

    /**
     * 删除药品档案（软删除）
     */
    public function destroy(int $id): JsonResponse
    {
        $medicine = Medicine::find($id);

        if (!$medicine) {
            return $this->error('药品档案不存在', [], 404);
        }

        $medicine->delete();

        return $this->success('药品档案删除成功');
    }

    /**
     * 切换启用/禁用状态
     */
    public function toggleStatus(int $id): JsonResponse
    {
        $medicine = Medicine::find($id);

        if (!$medicine) {
            return $this->error('药品档案不存在', [], 404);
        }

        $medicine->update(['status' => $medicine->status === 1 ? 0 : 1]);

        $statusText = $medicine->status === 1 ? '启用' : '禁用';
        return $this->success("药品已{$statusText}", $medicine->toArray());
    }

    /**
     * 搜索药品档案（供药品列表选择器使用）
     * 返回精简字段，支持关键词模糊搜索
     */
    public function search(Request $request): JsonResponse
    {
        $keyword = $request->input('keyword', '');

        $query = Medicine::where('status', 1);

        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('generic_name', 'like', "%{$keyword}%")
                    ->orWhere('trade_name', 'like', "%{$keyword}%")
                    ->orWhere('approval_number', 'like', "%{$keyword}%")
                    ->orWhere('manufacturer', 'like', "%{$keyword}%");
            });
        }

        $medicines = $query->select([
            'id',
            'generic_name',
            'trade_name',
            'approval_number',
            'type',
            'dosage_form',
            'manufacturer',
            'dosage',
            'dosage_unit',
            'default_usage',
            'default_dosage',
            'default_dosage_unit',
            'default_frequency',
            'default_days',
            'default_remark',
            'min_pack_qty',
            'min_pack_unit',
            'pack_unit',
            'retail_price',
            'prescription_type'
        ])->limit(50)->get();

        return $this->success('搜索成功', $medicines->toArray());
    }


    /**
     * 导入医保药品目录（Excel）
     */
    public function importInsurance(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ], [
            'file.required' => '请上传文件',
            'file.mimes' => '仅支持 xlsx、xls、csv 格式',
            'file.max' => '文件大小不能超过 10MB',
        ]);

        try {
            $import = new MedicineInsuranceImport();
            Excel::import($import, $request->file('file'));

            $result = $import->getResult();

            return $this->success('导入完成', $result);
        } catch (\Exception $e) {
            return $this->error('导入失败：' . $e->getMessage());
        }
    }

    /**
     * 下载医保药品导入模板
     */
    public function downloadInsuranceTemplate(): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $templatePath = storage_path('app/templates/medical_insurance_template.xlsx');

        if (!file_exists($templatePath)) {
            // 动态生成模板
            $headers = [
                '医保编码',
                '药品名称',
                '剂型',
                '规格',
                '生产厂家',
                '批准文号',
                '医保类别',
                '目录分类',
                '挂网价',
                '限价',
                '结算方式',
                '备注',
            ];

            $example = [
                'YBJ01AAA001A001',
                '阿莫西林胶囊',
                '胶囊',
                '0.5g*24粒/盒',
                '珠海联邦制药股份有限公司',
                'H20003263',
                '甲类',
                '西药',
                '12.80',
                '15.00',
                '优先统筹',
                '',
            ];

            // 使用简单的 CSV 作为模板
            if (!is_dir(dirname($templatePath))) {
                mkdir(dirname($templatePath), 0755, true);
            }

            $fp = fopen($templatePath, 'w');
            // UTF-8 BOM for Excel compatibility
            fwrite($fp, "\xEF\xBB\xBF");
            fputcsv($fp, $headers);
            fputcsv($fp, $example);
            fclose($fp);

            // 重命名为 xlsx 兼容的 csv
            $csvPath = storage_path('app/templates/medical_insurance_template.csv');
            if ($templatePath !== $csvPath) {
                rename($templatePath, $csvPath);
                $templatePath = $csvPath;
            }
        }

        return response()->download($templatePath, '医保药品导入模板.csv');
    }

    /**
     * 自动生成商品编码
     */
    private function generateDrugCode(): string
    {
        $prefix = 'MED';
        $date = date('Ymd');
        $last = Medicine::withTrashed()
            ->where('drug_code', 'like', "{$prefix}{$date}%")
            ->orderBy('drug_code', 'desc')
            ->value('drug_code');

        if ($last) {
            $seq = intval(substr($last, -4)) + 1;
        } else {
            $seq = 1;
        }

        return $prefix . $date . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
