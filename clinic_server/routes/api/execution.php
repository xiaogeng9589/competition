<?php

use App\Http\Controllers\Patient\ExecutionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'workspace:clinic'])->prefix('executions')->group(function () {
    Route::get('/catalog', [ExecutionController::class, 'catalog'])->middleware('permission:EXECUTION_VIEW');
    Route::get('/', [ExecutionController::class, 'index'])->middleware('permission:EXECUTION_VIEW');
    Route::get('/{id}', [ExecutionController::class, 'show'])->middleware('permission:EXECUTION_VIEW');
    Route::post('/', [ExecutionController::class, 'store'])->middleware('permission:EXECUTION_CREATE');
    Route::post('/{id}/perform', [ExecutionController::class, 'perform'])->middleware('permission:EXECUTION_PERFORM');
});
