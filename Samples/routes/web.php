<?php

use Illuminate\Support\Facades\Route;
use Modules\Samples\Http\Controllers\SampleController;
use Modules\Samples\Http\Controllers\SampleManagementController;
use Modules\Samples\Http\Controllers\SampleTransferController;
use Modules\Samples\Http\Controllers\SamplePreparationController;
use Modules\Samples\Http\Controllers\SampleDisposalController;
use Modules\Samples\Http\Controllers\StorageLocationController;
use Modules\Samples\Http\Controllers\BarcodeTrackingController;

// --- NUMUNE İŞLEMLERİ (BARKOD OLUŞTURMA) ---
Route::controller(SampleController::class)->prefix('samples')->name('samples.')->group(function () {
    Route::get('/create', 'create')->name('create');
    Route::get('/get-items/{offerId}', 'getOfferItems')->name('get-items');
    Route::post('/store', 'store')->name('store');
    Route::get('/print/{id}', 'printLabel')->name('print');
    Route::delete('/{id}', 'destroy')->name('destroy'); 
    Route::get('/print-bulk', 'printBulk')->name('print-bulk');
    Route::get('/search-parameters', 'searchParameters')->name('search-parameters');
    // Eski bağlantılar bozulmasın; v2 artık standart etiket akışına yönlenir.
    Route::get('/print-bulk-v2', 'printBulkV2')->name('print-bulk-v2');
    Route::post('/store-delivery-plan', 'storeDeliveryPlan')->name('store-delivery-plan');
    Route::get('/print-delivery/{plan_id}', 'printDelivery')->name('print-delivery');
    Route::get('/print-lab-receipt/{offer_id}', 'printLabReceipt')->name('print-lab-receipt');
    Route::post('/{id}/update-status', 'updateStatus')->name('update-status');
});

// --- BARKOD KONTROL MASASI (BKM) ---
Route::prefix('barcode-tracker')->name('barcode-tracker.')->group(function() {
    Route::get('/', [BarcodeTrackingController::class, 'index'])->name('index');
    Route::get('/search', [BarcodeTrackingController::class, 'search'])->name('search');
});

// --- NUMUNE KABUL VE YÖNETİMİ ---
Route::controller(SampleManagementController::class)->prefix('sample-management')->name('sample-management.')->group(function() {
    Route::get('/', 'index')->name('index');
    Route::post('/find-barcode', 'findByBarcode')->name('find');
    Route::post('/accept', 'accept')->name('accept');
    Route::post('/update', 'update')->name('update');
    Route::get('/get-by-offer', 'getSamplesByOffer')->name('get-by-offer');
    Route::post('/accept-multiple', 'acceptMultiple')->name('accept-multiple');
    Route::post('/find-offer-by-barcode', 'findOfferByBarcode')->name('find-offer-by-barcode');
    Route::get('/get-details/{id}', 'getSampleDetails')->name('get-details');
    Route::post('/update-accepted-details/{id}', 'updateAcceptedDetails')->name('update-accepted-details');
    Route::post('/revert-acceptance/{id}', 'revertAcceptance')->name('revert-acceptance');
    Route::get('/print-delivery/{offer_no}', 'printDeliveryForm')->name('print-delivery');
});

// --- NUMUNE TRANSFER VE LOJİSTİK ---
Route::prefix('sample-transfers')->name('sample-transfers.')->group(function() {
    Route::get('/', [SampleTransferController::class, 'index'])->name('index');
    Route::post('/store', [SampleTransferController::class, 'store'])->name('store');
    Route::post('/start/{id}', [SampleTransferController::class, 'startTransfer'])->name('start');
    Route::post('/complete/{id}', [SampleTransferController::class, 'completeTransfer'])->name('complete');
});

// --- NUMUNE ÖN İŞLEMLER (PREPARATION) ---
Route::prefix('sample-preparations')->name('sample-preparations.')->group(function() {
    Route::get('/', [SamplePreparationController::class, 'index'])->name('index');
    Route::post('/store', [SamplePreparationController::class, 'store'])->name('store');
    Route::post('/start/{id}', [SamplePreparationController::class, 'start'])->name('start');
    Route::post('/complete/{id}', [SamplePreparationController::class, 'complete'])->name('complete');
    Route::get('/get-accepted-samples', [SamplePreparationController::class, 'getAcceptedSamples'])->name('get-accepted-samples');
    Route::post('/store-multiple', [SamplePreparationController::class, 'storeMultiple'])->name('store-multiple');
    Route::delete('/revert/{id}', [SamplePreparationController::class, 'revertPreparation'])->name('revert');
    Route::post('/revert-all/{offerId}', [SamplePreparationController::class, 'revertAllPreparations'])->name('revert-all');
    Route::get('/get-offer-samples-for-prep/{offerId}', [SamplePreparationController::class, 'getOfferSamplesForPrep'])->name('get-offer-samples');
    Route::post('/bulk-complete', [SamplePreparationController::class, 'bulkComplete'])->name('bulk-complete');
    Route::get('/get-completed-offer-preps/{offerId}', [SamplePreparationController::class, 'getCompletedOfferPreps'])->name('get-completed-offer-preps');
    Route::get('/get-pending-receipt', [SamplePreparationController::class, 'getPendingReceiptSamples'])->name('get-pending-receipt');
    Route::post('/receive-samples', [SamplePreparationController::class, 'receiveSamples'])->name('receive-samples');
});

// --- NUMUNE İMHA ---
Route::prefix('sample-disposals')->name('sample-disposals.')->group(function() {
    Route::get('/', [SampleDisposalController::class, 'index'])->name('index');
    Route::post('/store', [SampleDisposalController::class, 'store'])->name('store');
    Route::post('/approve/{id}', [SampleDisposalController::class, 'approve'])->name('approve');
    Route::post('/complete/{id}', [SampleDisposalController::class, 'complete'])->name('complete');
    Route::get('/print/{id}', [SampleDisposalController::class, 'printForm'])->name('print');
});

// --- DEPO TANIMLARI ---
Route::resource('storage-locations', StorageLocationController::class)->only(['index', 'store', 'destroy']);