<?php

use App\Http\Controllers\Drug\DrugController;
use App\Http\Controllers\Drug\DrugCategoryController;
use App\Http\Controllers\Drug\DrugBatchController;
use App\Http\Controllers\Drug\DrugStockController;
use App\Http\Controllers\Drug\StockController;
use App\Http\Controllers\Drug\DrugApplyController;
use App\Http\Controllers\Drug\DrugAcceptanceController;
use App\Http\Controllers\Drug\DrugMaintenanceController;
use App\Http\Controllers\Drug\DrugTraceController;
use App\Http\Controllers\Drug\TemperatureHumidityController;
use App\Http\Controllers\Drug\MedicineController;
use Illuminate\Support\Facades\Route;

// ==================== 药品档案管理接口 ====================
Route::middleware(['auth:sanctum', 'workspace:clinic'])->group(function () {
    Route::prefix('drugs')->group(function () {
        Route::post('/', [DrugController::class, 'createDrug']);
        Route::put('/{id}', [DrugController::class, 'updateDrug']);
        Route::put('/{id}/offline', [DrugController::class, 'offlineDrug']);
        Route::put('/{id}/online', [DrugController::class, 'onlineDrug']);
        Route::get('/', [DrugController::class, 'getDrugList']);
        Route::get('/{id}', [DrugController::class, 'getDrugDetail']);
    });

    Route::prefix('drug-categories')->group(function () {
        Route::get('/', [DrugCategoryController::class, 'index']);
        Route::post('/', [DrugCategoryController::class, 'store']);
        Route::put('/{id}', [DrugCategoryController::class, 'update']);
        Route::delete('/{id}', [DrugCategoryController::class, 'destroy']);
        Route::post('/batch-toggle-status', [DrugCategoryController::class, 'batchToggleStatus']);
    });

    Route::prefix('drug-batches')->group(function () {
        Route::get('/', [DrugBatchController::class, 'index']);
        Route::get('/available', [DrugBatchController::class, 'getAvailableBatches']);
        Route::get('/{id}', [DrugBatchController::class, 'show']);
        Route::put('/{id}', [DrugBatchController::class, 'update']);
    });
});

// ==================== 库存管理接口 ====================
Route::middleware(['auth:sanctum', 'workspace:clinic'])->group(function () {
    Route::prefix('stocks')->group(function () {
        // 预警查询
        Route::get('/alerts/expiry', [DrugStockController::class, 'expiryAlerts']);
        Route::get('/alerts/stock', [DrugStockController::class, 'stockAlerts']);
        Route::get('/alerts', [StockController::class, 'getStockAlerts']);

        // 药品入库管理
        Route::post('/in', [DrugStockController::class, 'stockIn']);
        Route::get('/in', [DrugStockController::class, 'inStockList']);

        // 药品出库管理
        Route::post('/out', [DrugStockController::class, 'stockOut']);
        Route::get('/out', [DrugStockController::class, 'outStockList']);

        // 库存盘点管理
        Route::post('/checks', [DrugStockController::class, 'createCheck']);
        Route::put('/checks/{id}/confirm', [DrugStockController::class, 'confirmCheck']);
        Route::get('/checks', [DrugStockController::class, 'checkList']);

        // 旧接口保留兼容
        Route::post('/', [StockController::class, 'createStockCheck']);
        Route::post('/{id}/items', [StockController::class, 'addStockCheckItem']);
        Route::put('/{id}/submit', [StockController::class, 'submitStockCheck']);
        Route::put('/{id}/audit', [StockController::class, 'auditStockCheck']);
        Route::get('/', [StockController::class, 'getStockChecks']);
        Route::get('/{id}', [StockController::class, 'getStockCheckDetail']);

        // 库存预警
        Route::get('/alerts', [StockController::class, 'getStockAlerts']);

        // 盘点记录详情
        Route::get('/{id}', [StockController::class, 'getStockCheckDetail']);
    });
});

// ==================== 药品领用管理接口 ====================
Route::middleware(['auth:sanctum', 'workspace:clinic'])->group(function () {
    Route::prefix('drug-applies')->group(function () {
        Route::post('/', [DrugApplyController::class, 'createDrugApply']);
        Route::put('/{id}/audit', [DrugApplyController::class, 'auditDrugApply']);
        Route::put('/{id}/cancel', [DrugApplyController::class, 'cancelDrugApply']);
        Route::get('/', [DrugApplyController::class, 'getDrugApplyList']);
        Route::get('/{id}', [DrugApplyController::class, 'getDrugApplyDetail']);
        Route::get('/records', [DrugApplyController::class, 'getDrugApplyRecords']);
    });
});

// ==================== 药品档案管理接口 ====================
Route::middleware(['auth:sanctum', 'workspace:clinic'])->group(function () {
    Route::prefix('medicines')->group(function () {
        Route::get('/search', [MedicineController::class, 'search']);
        Route::get('/insurance-template', [MedicineController::class, 'downloadInsuranceTemplate']);
        Route::post('/import-insurance', [MedicineController::class, 'importInsurance']);
        Route::get('/', [MedicineController::class, 'index']);
        Route::post('/', [MedicineController::class, 'store']);
        Route::get('/{id}', [MedicineController::class, 'show']);
        Route::put('/{id}', [MedicineController::class, 'update']);
        Route::delete('/{id}', [MedicineController::class, 'destroy']);
        Route::put('/{id}/toggle-status', [MedicineController::class, 'toggleStatus']);
    });
});

// ==================== GSP管理接口 ====================
Route::middleware(['auth:sanctum', 'workspace:clinic'])->group(function () {
    Route::prefix('drug-acceptance')->group(function () {
        Route::get('/', [DrugAcceptanceController::class, 'index']);
        Route::put('/{id}/accept', [DrugAcceptanceController::class, 'accept']);
    });

    Route::prefix('drug-maintenance')->group(function () {
        Route::get('/', [DrugMaintenanceController::class, 'index']);
        Route::post('/', [DrugMaintenanceController::class, 'store']);
    });

    Route::prefix('temperature-humidity')->group(function () {
        Route::get('/', [TemperatureHumidityController::class, 'index']);
        Route::post('/', [TemperatureHumidityController::class, 'store']);
    });

    Route::prefix('drug-trace')->group(function () {
        Route::get('/', [DrugTraceController::class, 'index']);
        Route::get('/drug/{drugId}', [DrugTraceController::class, 'traceByDrug']);
    });
});
