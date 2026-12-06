<?php

use App\Http\Controllers\Patient\PatientPortalController as Portal;
use Illuminate\Support\Facades\Route;

Route::prefix('patient-portal')->middleware('throttle:60,1')->group(function () {
    Route::get('clinic', [Portal::class, 'clinic']);
    Route::get('doctors', [Portal::class, 'doctors']);
    Route::get('slots', [Portal::class, 'slots']);
    Route::post('login', [Portal::class, 'login'])->middleware('throttle:patient-login');
    Route::post('phone-login', [Portal::class, 'phoneLogin'])->middleware('throttle:patient-login');
    Route::get('me', [Portal::class, 'me']);
    Route::put('profile', [Portal::class, 'updateProfile']);
    Route::post('logout', [Portal::class, 'logout']);
    Route::get('registers', [Portal::class, 'registers']);
    Route::post('registers', [Portal::class, 'createRegister']);
    Route::post('registers/{id}/cancel', [Portal::class, 'cancelRegister'])->whereNumber('id');
    Route::post('items', [Portal::class, 'store']);
    Route::post('items/{id}/action', [Portal::class, 'action'])->whereNumber('id');
    Route::get('ai-doctor/session', [Portal::class, 'aiDoctorSession']);
    Route::post('ai-doctor/messages', [Portal::class, 'aiDoctorSend']);
    Route::post('ai-doctor/handoff', [Portal::class, 'aiDoctorHandoff']);
    Route::post('ai-doctor/resume-ai', [Portal::class, 'aiDoctorResume']);
});

Route::prefix('patient-portal-inbox')->middleware(['auth:sanctum', 'workspace:clinic'])->group(function () {
    Route::post('/', [Portal::class, 'publish'])->middleware('permission:PATIENT_EDIT');
    Route::get('/', [Portal::class, 'inbox'])->middleware('permission:PATIENT_VIEW');
    Route::post('{id}/reply', [Portal::class, 'reply'])->middleware('permission:PATIENT_EDIT');
    Route::get('ai-handoffs', [Portal::class, 'aiHandoffList']);
    Route::get('ai-handoffs/{sessionId}', [Portal::class, 'aiHandoffDetail'])->whereNumber('sessionId');
    Route::post('ai-handoffs/{sessionId}/reply', [Portal::class, 'aiHandoffReply'])->whereNumber('sessionId');
    Route::post('ai-handoffs/{sessionId}/resolve', [Portal::class, 'aiHandoffResolve'])->whereNumber('sessionId');
    Route::post('ai-handoffs/{sessionId}/ai-draft', [Portal::class, 'aiHandoffDraft'])->whereNumber('sessionId');
});
