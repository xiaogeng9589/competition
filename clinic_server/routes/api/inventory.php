<?php

use App\Http\Controllers\Inventory\InventoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'workspace:clinic'])->prefix('inventory')->group(function () {
    Route::get('/dashboard', [InventoryController::class, 'dashboard'])->middleware('permission:INVENTORY_OVERVIEW');
    Route::get('/market-drugs/search', [InventoryController::class, 'searchMarketDrugs'])->middleware('permission:INVENTORY_OVERVIEW,INVENTORY_RECEIPT,DRUG_LIST');
    Route::post('/market-drugs/ensure', [InventoryController::class, 'ensureMarketDrug'])->middleware('permission:INVENTORY_RECEIPT,DRUG_LIST');
    Route::post('/drugs', [InventoryController::class, 'createClinicDrug'])->middleware('permission:INVENTORY_RECEIPT,DRUG_LIST');
    Route::get('/receipts/vision-status', [InventoryController::class, 'visionStatus'])->middleware('permission:INVENTORY_RECEIPT');
    Route::post('/receipts/recognize-photo', [InventoryController::class, 'recognizeReceiptPhoto'])->middleware('permission:INVENTORY_RECEIPT');
    Route::post('/receipts/match-lines', [InventoryController::class, 'matchReceiptLines'])->middleware('permission:INVENTORY_RECEIPT');
    Route::get('/items', [InventoryController::class, 'items'])->middleware('permission:INVENTORY_OVERVIEW,INVENTORY_RECEIPT,INVENTORY_ISSUE');
    Route::get('/items/{id}/detail', [InventoryController::class, 'itemDetail'])->middleware('permission:INVENTORY_OVERVIEW');
    Route::put('/items/{id}/detail', [InventoryController::class, 'updateItemDetail'])->middleware('permission:INVENTORY_RECEIPT');
    Route::post('/items', [InventoryController::class, 'saveItem'])->middleware('permission:INVENTORY_RECEIPT');
    Route::put('/items/{id}', [InventoryController::class, 'saveItem'])->middleware('permission:INVENTORY_RECEIPT');
    Route::get('/stocks', [InventoryController::class, 'stocks'])->middleware('permission:INVENTORY_OVERVIEW');
    Route::get('/stocks/batches', [InventoryController::class, 'batchStocks'])->middleware('permission:INVENTORY_OVERVIEW,INVENTORY_COUNT');
    Route::get('/alerts', [InventoryController::class, 'alerts'])->middleware('permission:INVENTORY_OVERVIEW');
    Route::get('/movements', [InventoryController::class, 'movements'])->middleware('permission:INVENTORY_OVERVIEW');

    foreach ([
        'receipts' => ['receipt', 'INVENTORY_RECEIPT'],
        'issues' => ['issue', 'INVENTORY_ISSUE'],
        'damages' => ['damage', 'INVENTORY_DAMAGE'],
        'counts' => ['count', 'INVENTORY_COUNT'],
    ] as $prefix => [$type, $permission]) {
        Route::get("/{$prefix}", [InventoryController::class, 'documents'])->defaults('type', $type)->middleware("permission:{$permission}");
        Route::post("/{$prefix}", [InventoryController::class, 'storeDocument'])->defaults('type', $type)->middleware("permission:{$permission}");
        Route::get("/{$prefix}/{id}", [InventoryController::class, 'document'])->defaults('type', $type)->middleware("permission:{$permission}");
        Route::post("/{$prefix}/{id}/cancel", [InventoryController::class, 'cancelDocument'])->defaults('type', $type)->middleware("permission:{$permission}");
    }

    Route::post('/receipts/{id}/inspect', [InventoryController::class, 'inspectReceipt'])->middleware('permission:INVENTORY_RECEIPT');
    Route::post('/receipts/{id}/complete', [InventoryController::class, 'completeDocument'])->defaults('type', 'receipt')->middleware('permission:INVENTORY_RECEIPT');
    Route::post('/issues/{id}/complete', [InventoryController::class, 'completeDocument'])->defaults('type', 'issue')->middleware('permission:INVENTORY_ISSUE');
    Route::post('/damages/{id}/submit', [InventoryController::class, 'submitDocument'])->defaults('type', 'damage')->middleware('permission:INVENTORY_DAMAGE');
    Route::post('/damages/{id}/approve', [InventoryController::class, 'approveDocument'])->defaults('type', 'damage')->middleware('permission:INVENTORY_DAMAGE_APPROVE');
    Route::post('/damages/{id}/reject', [InventoryController::class, 'rejectDocument'])->defaults('type', 'damage')->middleware('permission:INVENTORY_DAMAGE_APPROVE')->name('inventory.damage.reject');
    Route::post('/counts/{id}/submit', [InventoryController::class, 'submitDocument'])->defaults('type', 'count')->middleware('permission:INVENTORY_COUNT');
    Route::post('/counts/{id}/approve', [InventoryController::class, 'approveDocument'])->defaults('type', 'count')->middleware('permission:INVENTORY_COUNT_APPROVE');
    Route::post('/counts/{id}/reject', [InventoryController::class, 'rejectDocument'])->defaults('type', 'count')->middleware('permission:INVENTORY_COUNT_APPROVE')->name('inventory.count.reject');

    Route::get('/suppliers', [InventoryController::class, 'suppliers'])->middleware('permission:INVENTORY_SUPPLIER');
    Route::post('/suppliers', [InventoryController::class, 'saveSupplier'])->middleware('permission:INVENTORY_SUPPLIER');
    Route::put('/suppliers/{id}', [InventoryController::class, 'saveSupplier'])->middleware('permission:INVENTORY_SUPPLIER');

    Route::get('/settlements', [InventoryController::class, 'settlements'])->middleware('permission:INVENTORY_SETTLEMENT');
    Route::post('/settlements', [InventoryController::class, 'createSettlement'])->middleware('permission:INVENTORY_SETTLEMENT');
    Route::post('/settlements/{id}/{action}', [InventoryController::class, 'settlementAction'])
        ->whereIn('action', ['submit', 'approve', 'reject'])
        ->middleware('permission:INVENTORY_SETTLEMENT');
    Route::post('/settlements/{id}/pay', [InventoryController::class, 'settlementAction'])->defaults('action', 'pay')->middleware('permission:INVENTORY_SETTLEMENT_PAY');

    Route::get('/nhsa-catalogs', [InventoryController::class, 'catalogs'])->middleware('permission:INVENTORY_NHSA_CATALOG');
    Route::post('/nhsa-catalogs/import', [InventoryController::class, 'importCatalog'])->middleware('permission:INVENTORY_NHSA_CATALOG');
    Route::post('/catalog-mappings', [InventoryController::class, 'mapCatalog'])->middleware('permission:INVENTORY_NHSA_CATALOG');

    Route::get('/trace', [InventoryController::class, 'traceJobs'])->middleware('permission:INVENTORY_TRACE');
    Route::post('/trace', [InventoryController::class, 'submitTrace'])->middleware('permission:INVENTORY_TRACE');
    Route::post('/trace/jobs/{id}/retry', [InventoryController::class, 'retryTrace'])->middleware('permission:INVENTORY_TRACE');
    Route::post('/pharmacy/dispense', [InventoryController::class, 'dispense'])->middleware('permission:PRESCRIPTION_AUDIT');
});
