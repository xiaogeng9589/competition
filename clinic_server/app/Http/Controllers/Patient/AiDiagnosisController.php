<?php

namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;

use App\Services\AiDiagnosisService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AiDiagnosisController extends Controller
{
    private AiDiagnosisService $aiService;

    public function __construct(AiDiagnosisService $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * 获取支持的 AI 模型列表
     * GET /api/ai/diagnosis/providers
     */
    public function providers(): JsonResponse
    {
        return response()->json([
            'code' => 200,
            'msg' => '获取成功',
            'data' => AiDiagnosisService::getProviders(),
        ]);
    }

    /**
     * 生成 AI 诊断建议
     * POST /api/ai/diagnosis/generate
     */
    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'patient_id' => 'required|integer|exists:patient_infos,id',
            'visit_record_id' => 'nullable|integer|exists:patient_visit_records,id',
            'medical_record' => 'required|array',
            'medical_record.chief_complaint' => 'nullable|string|max:500',
            'medical_record.present_illness' => 'nullable|string|max:2000',
            'medical_record.past_history' => 'nullable|string|max:1000',
            'medical_record.allergy_history' => 'nullable|string|max:500',
            'medical_record.physical_exam' => 'nullable|string|max:1000',
            'medical_record.tcm_diagnosis' => 'nullable|string|max:1000',
            'history_records' => 'nullable|array',
            'provider' => 'nullable|string|in:baichuan,baichuan_m3',
            'mode' => 'nullable|string|in:western,tcm',
            'tcm_school' => 'nullable|string|in:shanghan,wenbing,jingfang,shifang,huozhenpai,butuopai',
            'treatment_methods' => 'nullable|array',
            'treatment_methods.*' => 'string|in:herbs,acupuncture,moxibustion,cupping,scraping,plaster',
            'herb_count_range' => 'nullable|string|in:5-8,10-15,15-20',
        ]);

        $user = $request->user();

        // 切换 AI 提供商
        if (!empty($validated['provider'])) {
            $this->aiService->setProvider($validated['provider']);
        }

        // 检查是否有主诉或现病史
        $medicalRecord = $validated['medical_record'];
        if (empty($medicalRecord['chief_complaint']) && empty($medicalRecord['present_illness'])) {
            return response()->json([
                'code' => 422,
                'msg' => '请至少填写主诉或现病史',
                'data' => null,
            ], 422);
        }

        try {
            $result = $this->aiService->generateDiagnosis(
                data: $validated,
                userId: $user->id,
                clinicId: $user->clinic_id
            );

            return response()->json([
                'code' => 200,
                'msg' => '生成成功',
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'msg' => $e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    /**
     * 流式生成 AI 诊断建议（支持实时思考过程）
     * POST /api/ai/diagnosis/stream
     */
    public function stream(Request $request): StreamedResponse
    {
        // 设置更长的执行时间（流式请求可能需要较长时间）
        set_time_limit(300);

        $validated = $request->validate([
            'patient_id' => 'required|integer|exists:patient_infos,id',
            'visit_record_id' => 'nullable|integer|exists:patient_visit_records,id',
            'medical_record' => 'required|array',
            'medical_record.chief_complaint' => 'nullable|string|max:500',
            'medical_record.present_illness' => 'nullable|string|max:2000',
            'medical_record.past_history' => 'nullable|string|max:1000',
            'medical_record.allergy_history' => 'nullable|string|max:500',
            'medical_record.physical_exam' => 'nullable|string|max:1000',
            'medical_record.tcm_diagnosis' => 'nullable|string|max:1000',
            'history_records' => 'nullable|array',
            'provider' => 'nullable|string|in:baichuan,baichuan_m3',
            'mode' => 'nullable|string|in:western,tcm',
            'tcm_school' => 'nullable|string|in:shanghan,wenbing,jingfang,shifang,huozhenpai,butuopai',
            'treatment_methods' => 'nullable|array',
            'treatment_methods.*' => 'string|in:herbs,acupuncture,moxibustion,cupping,scraping,plaster',
            'herb_count_range' => 'nullable|string|in:5-8,10-15,15-20',
        ]);

        $user = $request->user();

        // 切换 AI 提供商
        if (!empty($validated['provider'])) {
            $this->aiService->setProvider($validated['provider']);
        }

        $origin = $request->header('Origin') ?: 'http://localhost:3006';

        // 检查是否有主诉或现病史
        $medicalRecord = $validated['medical_record'];
        if (empty($medicalRecord['chief_complaint']) && empty($medicalRecord['present_illness'])) {
            return response()->stream(function () {
                echo "data: " . json_encode(['error' => '请至少填写主诉或现病史']) . "\n\n";
                ob_flush();
                flush();
            }, 200, [
                'Content-Type' => 'text/event-stream',
                'Cache-Control' => 'no-cache',
                'Connection' => 'keep-alive',
                'X-Accel-Buffering' => 'no',
                'Access-Control-Allow-Origin' => $origin,
                'Access-Control-Allow-Credentials' => 'true',
            ]);
        }

        return response()->stream(function () use ($validated, $user) {
            $this->aiService->streamDiagnosis(
                data: $validated,
                userId: $user->id,
                clinicId: $user->clinic_id
            );
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
            'Access-Control-Allow-Origin' => $origin,
            'Access-Control-Allow-Credentials' => 'true',
        ]);
    }
}
