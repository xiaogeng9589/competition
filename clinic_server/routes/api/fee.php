<?php

use App\Http\Controllers\Fee\FeeController;
use App\Http\Controllers\Fee\SettlementController;
use App\Http\Controllers\Fee\ReportController;
use App\Http\Controllers\Fee\MedicareConfigController;
use App\Http\Controllers\Fee\HealthCardConfigController;
use Illuminate\Support\Facades\Route;

// ==================== 费用管理接口 ====================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('fees')->middleware('workspace:clinic')->group(function () {
        Route::post('/', [FeeController::class, 'createFeeItem']);
        Route::put('/workbench-action', [FeeController::class, 'workbenchAction']);
        Route::put('/{id}', [FeeController::class, 'updateFeeItem']);
        Route::put('/{id}/line-price', [FeeController::class, 'updateLine']);
        Route::put('/{id}/discount', [FeeController::class, 'discountFeeItem']);
        Route::get('/patient-list', [FeeController::class, 'getPatientFeeList']);
        Route::get('/patient/{patientId}', [FeeController::class, 'getPatientFeeDetail'])->where('patientId', '[0-9]+');
        Route::get('/patient/{patientId}/history', [FeeController::class, 'getPatientFeeHistory'])->where('patientId', '[0-9]+');
        Route::get('/', [FeeController::class, 'getFeeItems']);
        Route::put('/{id}/mark-paid', [FeeController::class, 'markPaid'])->where('id', '[0-9]+');
        Route::put('/{id}/mark-arrears', [FeeController::class, 'markArrears'])->where('id', '[0-9]+');
        Route::put('/{id}/refund', [FeeController::class, 'refund'])->where('id', '[0-9]+');
        Route::get('/{id}', [FeeController::class, 'getFeeItemDetail'])->where('id', '[0-9]+');
    });
});

// ==================== 报表管理接口 ====================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('reports')->middleware('workspace:clinic')->group(function () {
        Route::get('/drug-sales', [ReportController::class, 'getDrugSalesReport']);
        Route::get('/drug-stock-alerts', [ReportController::class, 'getDrugStockAlertReport']);
        Route::get('/patient-growth', [ReportController::class, 'getPatientGrowthReport']);
        Route::get('/patient-disease-distribution', [ReportController::class, 'getPatientDiseaseDistributionReport']);
        Route::get('/revenue', [ReportController::class, 'getRevenueReport'])->middleware('permission:REPORT_REVENUE');
        Route::get('/clinic-comparison', [ReportController::class, 'getClinicComparisonReport']);
        Route::get('/doctor-visit', [ReportController::class, 'getDoctorVisitReport']);
        Route::get('/department-visit', [ReportController::class, 'getDepartmentVisitReport']);
        Route::get('/disease-ranking', [ReportController::class, 'getDiseaseRanking']);
    });
});

// ==================== 结算管理接口 ====================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('settlements')->middleware('workspace:clinic')->group(function () {
        Route::post('/charge', [SettlementController::class, 'charge']);
        Route::post('/cash', [SettlementController::class, 'cashSettlement']);
        Route::post('/insurance', [SettlementController::class, 'insuranceSettlement']);
        Route::post('/online', [SettlementController::class, 'onlineSettlement']);
        Route::get('/{id}/print', [SettlementController::class, 'getSettlementPrintInfo']);
        Route::get('/', [SettlementController::class, 'getSettlementRecords']);
    });
});

// ==================== 医保配置管理接口 ====================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('medicare')->middleware('workspace:organization')->group(function () {
        Route::get('/config', [MedicareConfigController::class, 'getConfig'])->middleware('permission:MEDICARE_CONFIG');
        Route::post('/config', [MedicareConfigController::class, 'saveConfig'])->middleware('permission:MEDICARE_CONFIG');
        Route::post('/config/test', [MedicareConfigController::class, 'testConnection'])->middleware('permission:MEDICARE_CONFIG');
    });

    Route::prefix('health-card')->middleware('workspace:organization')->group(function () {
        Route::get('/config', [HealthCardConfigController::class, 'getConfig'])->middleware('permission:HEALTH_CARD_CONFIG');
        Route::post('/config', [HealthCardConfigController::class, 'saveConfig'])->middleware('permission:HEALTH_CARD_CONFIG');
        Route::post('/config/test', [HealthCardConfigController::class, 'testConnection'])->middleware('permission:HEALTH_CARD_CONFIG');
    });

    Route::post('/health-card/scan', [HealthCardConfigController::class, 'scanHealthCard'])
        ->middleware('workspace:clinic');
});
