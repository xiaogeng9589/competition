<?php

use App\Http\Controllers\Patient\PatientController;
use App\Http\Controllers\Patient\PatientVisitRecordController;
use App\Http\Controllers\Patient\RegisterRecordController;
use App\Http\Controllers\Patient\DiagnosisController;
use App\Http\Controllers\Patient\ExaminationController;
use App\Http\Controllers\Patient\ExaminationItemController;
use App\Http\Controllers\Patient\PrescriptionController;
use App\Http\Controllers\Patient\AiDiagnosisController;
use Illuminate\Support\Facades\Route;

// ==================== 患者档案管理接口 ====================
Route::middleware(['auth:sanctum', 'workspace:clinic'])->group(function () {
    Route::prefix('patients')->group(function () {
        Route::get('/{patientId}/follow-ups', [\App\Http\Controllers\Patient\PatientFollowUpController::class, 'index'])->middleware('permission:PATIENT_VIEW');
        Route::post('/{patientId}/follow-ups', [\App\Http\Controllers\Patient\PatientFollowUpController::class, 'store'])->middleware('permission:PATIENT_EDIT');
        Route::put('/{patientId}/follow-ups/{id}/complete', [\App\Http\Controllers\Patient\PatientFollowUpController::class, 'complete'])->middleware('permission:PATIENT_EDIT');
        Route::post('/', [PatientController::class, 'createPatient'])->middleware('permission:PATIENT_CREATE');
        Route::put('/{id}', [PatientController::class, 'updatePatient'])->middleware('permission:PATIENT_EDIT');
        Route::get('/', [PatientController::class, 'searchPatients'])->middleware('permission:PATIENT_LIST');
        Route::get('/{id}', [PatientController::class, 'getPatientDetail'])->middleware('permission:PATIENT_VIEW');
        Route::delete('/{id}', [PatientController::class, 'deletePatient'])->middleware('permission:PATIENT_DELETE');
        Route::get('/export', [PatientController::class, 'exportPatients'])->middleware('permission:PATIENT_EXPORT');
    });
});

// ==================== 挂号管理接口 ====================
Route::middleware(['auth:sanctum', 'workspace:clinic'])->group(function () {
    Route::prefix('registers')->group(function () {
        Route::get('/debug', [RegisterRecordController::class, 'debugUser']);
        Route::post('/', [RegisterRecordController::class, 'createRegister'])->middleware('permission:REGISTER_CREATE');
        Route::get('/', [RegisterRecordController::class, 'searchRegisters'])->middleware('permission:REGISTER_LIST');
        Route::get('/slots', [RegisterRecordController::class, 'getAvailableSlots'])->middleware('permission:REGISTER_LIST');
        Route::get('/calendar-summary', [RegisterRecordController::class, 'getCalendarSummary'])->middleware('permission:REGISTER_LIST');
        Route::get('/current-queue', [RegisterRecordController::class, 'getCurrentQueue'])->middleware('permission:REGISTER_LIST');
        Route::get('/poll', [RegisterRecordController::class, 'pollRegisters']);
        Route::get('/{id}', [RegisterRecordController::class, 'getRegisterDetail'])->middleware('permission:REGISTER_LIST');
        Route::put('/{id}/cancel', [RegisterRecordController::class, 'cancelRegister'])->middleware('permission:REGISTER_CANCEL');
        Route::post('/{id}/call', [RegisterRecordController::class, 'callQueue'])->middleware('permission:REGISTER_MANAGE,QUEUE_MANAGE');
        Route::put('/{id}/adjust', [RegisterRecordController::class, 'adjustQueueOrder'])->middleware('permission:REGISTER_MANAGE,QUEUE_MANAGE');
        Route::put('/{id}/pause', [RegisterRecordController::class, 'pauseForExamination'])->middleware('permission:REGISTER_MANAGE,QUEUE_MANAGE');
        Route::put('/{id}/resume', [RegisterRecordController::class, 'resumeFromExamination'])->middleware('permission:REGISTER_MANAGE,QUEUE_MANAGE');
    });
});

// ==================== 就诊记录管理接口 ====================
Route::middleware(['auth:sanctum', 'workspace:clinic'])->group(function () {
    Route::prefix('visit-records')->group(function () {
        Route::post('/', [PatientVisitRecordController::class, 'createVisitRecord'])->middleware('permission:VISIT_CREATE');
        Route::get('/patient/{patientId}', [PatientVisitRecordController::class, 'getPatientVisitRecords'])->middleware('permission:VISIT_LIST');
        Route::get('/', [PatientVisitRecordController::class, 'getVisitRecordsList'])->middleware('permission:VISIT_LIST');
        Route::get('/{id}', [PatientVisitRecordController::class, 'getVisitRecordDetail'])->middleware('permission:VISIT_VIEW');
        Route::put('/{id}', [PatientVisitRecordController::class, 'supplementVisitRecord'])->middleware('permission:VISIT_EDIT');
        Route::put('/{id}/nursing', [PatientVisitRecordController::class, 'supplementNursingRecord'])->middleware('permission:VISIT_NURSING');
        Route::put('/{id}/complete', [PatientVisitRecordController::class, 'completeVisit'])->middleware('permission:VISIT_EDIT');
    });
});

// ==================== 诊断管理接口 ====================
Route::middleware(['auth:sanctum', 'workspace:clinic'])->group(function () {
    Route::prefix('diagnoses')->group(function () {
        Route::get('/', [DiagnosisController::class, 'getDiagnoses'])->middleware('permission:DIAGNOSIS_LIST');
        Route::post('/', [DiagnosisController::class, 'createDiagnosis'])->middleware('permission:DIAGNOSIS_CREATE');
        Route::get('/patient/{patientId}', [DiagnosisController::class, 'getPatientDiagnoses'])->middleware('permission:DIAGNOSIS_LIST');
        Route::get('/{id}', [DiagnosisController::class, 'getDiagnosisDetail'])->middleware('permission:DIAGNOSIS_VIEW');
        Route::put('/{id}', [DiagnosisController::class, 'updateDiagnosis'])->middleware('permission:DIAGNOSIS_EDIT');
        Route::put('/{id}/archive', [DiagnosisController::class, 'archiveDiagnosis'])->middleware('permission:DIAGNOSIS_ARCHIVE');
    });
});

// ==================== 处方管理接口 ====================
Route::middleware(['auth:sanctum', 'workspace:clinic'])->group(function () {
    Route::prefix('prescriptions')->group(function () {
        Route::get('/pharmacy-staff', [PrescriptionController::class, 'pharmacyStaff'])->middleware('permission:PRESCRIPTION_LIST,PRESCRIPTION_AUDIT');
        Route::get('/', [PrescriptionController::class, 'getPrescriptions'])->middleware('permission:PRESCRIPTION_LIST');
        Route::post('/', [PrescriptionController::class, 'createPrescription'])->middleware('permission:PRESCRIPTION_CREATE');
        Route::put('/{id}/audit', [PrescriptionController::class, 'auditPrescription'])->middleware('permission:PRESCRIPTION_AUDIT');
        Route::get('/{id}', [PrescriptionController::class, 'getPrescriptionDetail'])->middleware('permission:PRESCRIPTION_VIEW');
        Route::put('/{id}/invalidate', [PrescriptionController::class, 'invalidatePrescription'])->middleware('permission:PRESCRIPTION_INVALIDATE');
        Route::get('/patient/{patientId}', [PrescriptionController::class, 'getPatientPrescriptions'])->middleware('permission:PRESCRIPTION_LIST');
    });
});

// ==================== AI 辅助诊疗接口 ====================
Route::middleware(['auth:sanctum', 'workspace:clinic'])->group(function () {
    Route::prefix('ai')->group(function () {
        Route::post('/prescription/resolve', [AiDiagnosisController::class, 'resolvePrescription']);
        Route::get('/diagnosis/providers', [AiDiagnosisController::class, 'providers']);
        Route::post('/diagnosis/generate', [AiDiagnosisController::class, 'generate']);
        Route::post('/diagnosis/stream', [AiDiagnosisController::class, 'stream']);
    });
});
