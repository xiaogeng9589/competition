<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateAiDiagnosisRequest;
use App\Services\AiDiagnosisService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AiDiagnosisController extends Controller
{
    public function __construct(private AiDiagnosisService $aiService) {}

    public function resolvePrescription(\Illuminate\Http\Request $request, \App\Services\AiPrescriptionFieldService $fields): JsonResponse
    {
        $input = $request->validate(['items' => 'present|array|max:30', 'services' => 'present|array|max:30', 'herbal_regimen' => 'nullable|array']);
        $resolved = $fields->resolve($input, (int) $request->user()->clinic_id);
        return response()->json(['code' => 200, 'msg' => '已按当前库存核对字段', 'data' => $resolved]);
    }

    public function providers(): JsonResponse
    {
        return response()->json(['code' => 200, 'msg' => '获取成功', 'data' => AiDiagnosisService::getProviders()]);
    }

    public function generate(GenerateAiDiagnosisRequest $request): JsonResponse
    {
        try {
            $result = $this->aiService->generateDiagnosis($request->validated(), $request->user()->id, $request->user()->clinic_id);

            return response()->json(['code' => 200, 'msg' => '生成成功', 'data' => $result]);
        } catch (\Exception $e) {
            return response()->json(['code' => 503, 'msg' => $e->getMessage(), 'data' => null], 503);
        }
    }

    public function stream(GenerateAiDiagnosisRequest $request): StreamedResponse
    {
        set_time_limit(300);
        $validated = $request->validated();
        $user = $request->user();

        return response()->stream(function () use ($validated, $user) {
            $this->aiService->streamDiagnosis($validated, $user->id, $user->clinic_id);
        }, 200, [
            'Content-Type' => 'text/event-stream; charset=utf-8',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
