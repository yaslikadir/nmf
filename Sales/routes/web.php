<?php

use Illuminate\Support\Facades\Route;
use Modules\Sales\Http\Controllers\CustomerRequestController;
use Modules\Sales\Http\Controllers\OfferController;
use Modules\Sales\Http\Controllers\OfferTemplateController;

/*
|--------------------------------------------------------------------------
| Sales (Satış Yönetimi) Modülü Rotaları
|--------------------------------------------------------------------------
| Bu rotaların başına SalesServiceProvider tarafından otomatik olarak 'admin/' ön eki,
| 'admin.' isim uzayı ve auth middleware'leri eklenmektedir.
*/

// ==========================================
// 1. MÜŞTERİ TALEP YÖNETİMİ
// ==========================================
Route::group(['prefix' => 'requests', 'as' => 'requests.'], function () {
    Route::get('/', [CustomerRequestController::class, 'index'])->name('index');
    Route::get('/create', [CustomerRequestController::class, 'create'])->name('create');
    Route::post('/', [CustomerRequestController::class, 'store'])->name('store');
    Route::get('/{request}/edit', [CustomerRequestController::class, 'edit'])->name('edit');
    Route::put('/{request}', [CustomerRequestController::class, 'update'])->name('update');
    Route::delete('/{request}', [CustomerRequestController::class, 'destroy'])->name('destroy');
    Route::get('/{id}/convert', [CustomerRequestController::class, 'convertToOffer'])->name('convert');
});

// ==========================================
// 2. TEKLİF YÖNETİMİ
// ==========================================
Route::get('get-customer-contacts/{id}', [OfferController::class, 'getContacts'])->name('offers.get-contacts');
Route::get('get-params-for-offer', [OfferController::class, 'getParamsForOffer'])->name('offers.get-params');
Route::get('offers/{offer}/print/{template}', [OfferTemplateController::class, 'exportPdf'])->name('offers.print');
Route::get('offers/{offer}/download-odt/{template}', [OfferTemplateController::class, 'downloadProposal'])->name('offers.download-odt');
Route::get('offers/{offer}/export/excel', [OfferController::class, 'exportExcel'])->name('offers.export.excel');
Route::resource('offers', OfferController::class);

// ==========================================
// 3. TEKLİF ŞABLONLARI YÖNETİMİ
// ==========================================
// Önce özel (manual) rotalar tanımlanmalı ki resource rotalarıyla çakışmasın
Route::get('offer-templates/download-test/{id}', [OfferTemplateController::class, 'downloadExample'])->name('offer-templates.download-test');
Route::get('offer-templates/{id}/download-raw', [OfferTemplateController::class, 'downloadRaw'])->name('offer-templates.download-raw');
Route::post('offer-templates/upload-asset', [OfferTemplateController::class, 'uploadAsset'])->name('offer-templates.upload-asset');
Route::get('offer-templates/{offer_template}/show', [OfferTemplateController::class, 'show'])->name('offer-templates.show');

// Ardından resource rotası
Route::resource('offer-templates', OfferTemplateController::class);