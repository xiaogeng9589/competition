<?php

use App\Http\Controllers\Patient\PatientPortalController as Portal;
use Illuminate\Support\Facades\Route;

\Illuminate\Support\Facades\RateLimiter::for('patient-login', fn (\Illuminate\Http\Request $request) =>
    \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by('patient-login:'.$request->ip()));

Route::prefix('patient-portal')->middleware('throttle:60,1')->group(function () {
    Route::get('clinic', [Portal::class, 'clinic']);
    Route::post('login', [Portal::class, 'login'])->middleware('throttle:patient-login');
    Route::get('me', [Portal::class, 'me']);
    Route::post('logout', [Portal::class, 'logout']);
    Route::post('items', [Portal::class, 'store']);
    Route::post('items/{id}/action', [Portal::class, 'action'])->whereNumber('id');
});
Route::prefix('patient-portal-inbox')->middleware(['auth:sanctum', 'workspace:clinic'])->group(function () {
    Route::post('/', [Portal::class, 'publish'])->middleware('permission:PATIENT_EDIT');
    Route::get('/', [Portal::class, 'inbox'])->middleware('permission:PATIENT_VIEW');
    Route::post('{id}/reply', [Portal::class, 'reply'])->middleware('permission:PATIENT_EDIT');
});
