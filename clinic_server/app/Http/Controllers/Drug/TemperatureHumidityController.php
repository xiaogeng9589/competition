<?php

namespace App\Http\Controllers\Drug;
use App\Http\Controllers\Controller;

use App\Models\Drug\TemperatureHumidityRecord;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TemperatureHumidityController extends Controller
{
    /**
     * 温湿度记录列表
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $query = TemperatureHumidityRecord::with(['monitorPerson']);

        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        } elseif ($request->input('clinic_id')) {
            $query->where('clinic_id', $request->input('clinic_id'));
        }

        if ($request->input('storage_area')) {
            $query->where('storage_area', $request->input('storage_area'));
        }

        if ($request->has('is_abnormal')) {
            $query->where('is_abnormal', $request->input('is_abnormal'));
        }

        // 日期范围筛选
        if ($request->input('start_date')) {
            $query->where('monitor_time', '>=', $request->input('start_date'));
        }
        if ($request->input('end_date')) {
            $query->where('monitor_time', '<=', $request->input('end_date') . ' 23:59:59');
        }

        $data = $query->orderBy('monitor_time', 'desc')
            ->paginate($request->input('page_size', 20));

        return $this->paginateData($data, '获取温湿度记录成功');
    }

    /**
     * 创建温湿度记录
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        $validated = $request->validate([
            'storage_area' => 'required|string|in:normal,cool,cold,frozen',
            'temperature' => 'required|numeric',
            'humidity' => 'required|numeric',
            'is_abnormal' => 'required|boolean',
            'abnormal_reason' => 'nullable|string|max:500',
            'treatment_measures' => 'nullable|string|max:500',
        ]);

        $clinicId = $user->isSuperAdmin()
            ? ($request->input('clinic_id') ?? 1)
            : $user->clinic_id;

        $record = TemperatureHumidityRecord::create(array_merge($validated, [
            'clinic_id' => $clinicId,
            'monitor_person_id' => $user->id,
            'monitor_time' => now(),
        ]));

        $record->load(['monitorPerson']);

        return $this->created('温湿度记录创建成功', $record->toArray());
    }
}
