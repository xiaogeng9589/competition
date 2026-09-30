<?php

namespace App\Http\Controllers\Drug;
use App\Http\Controllers\Controller;

use App\Models\Drug\DrugMaintenanceRecord;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DrugMaintenanceController extends Controller
{
    /**
     * 养护记录列表
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $query = DrugMaintenanceRecord::with(['drug', 'batch', 'maintenancePerson']);

        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        } elseif ($request->input('clinic_id')) {
            $query->where('clinic_id', $request->input('clinic_id'));
        }

        if ($request->input('maintenance_type')) {
            $query->where('maintenance_type', $request->input('maintenance_type'));
        }

        if ($request->input('maintenance_result')) {
            $query->where('maintenance_result', $request->input('maintenance_result'));
        }

        if ($request->input('drug_name')) {
            $query->whereHas('drug', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->input('drug_name') . '%');
            });
        }

        $data = $query->orderBy('maintenance_time', 'desc')
            ->paginate($request->input('page_size', 20));

        return $this->paginateData($data, '获取养护记录成功');
    }

    /**
     * 创建养护记录
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        $validated = $request->validate([
            'drug_id' => 'required|integer|exists:drug_infos,id',
            'batch_id' => 'nullable|integer|exists:drug_batches,id',
            'maintenance_type' => 'required|string|in:daily,special,emergency',
            'maintenance_content' => 'required|string|max:1000',
            'maintenance_result' => 'required|string|in:normal,abnormal',
            'problem_description' => 'nullable|string|max:1000',
            'treatment_measures' => 'nullable|string|max:1000',
        ]);

        $clinicId = $user->isSuperAdmin()
            ? ($request->input('clinic_id') ?? 1)
            : $user->clinic_id;

        $record = DrugMaintenanceRecord::create(array_merge($validated, [
            'clinic_id' => $clinicId,
            'maintenance_person_id' => $user->id,
            'maintenance_time' => now(),
        ]));

        $record->load(['drug', 'batch', 'maintenancePerson']);

        return $this->created('养护记录创建成功', $record->toArray());
    }
}
