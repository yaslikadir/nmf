<?php

use Illuminate\Support\Facades\Route;
use Modules\Inventory\Http\Controllers\DeviceController;
use Modules\Inventory\Http\Controllers\MaterialController;
use Modules\Inventory\Http\Controllers\InventoryController;
use Modules\Inventory\Http\Controllers\InventoryCountController;
use Modules\Inventory\Http\Middleware\InventoryBranchAccess;

// ==================================================
//  HERKESE AÇIK (GİRİŞ GEREKTİRMEYEN) ROTALAR
// ==================================================
// DİKKAT: Bu rota middleware kalkanının DIŞINDADIR!
Route::get('/device-verification/{inventory_no}', [DeviceController::class, 'publicVerification'])->name('public.device.show');


// ==================================================
//  ŞUBE VE GİRİŞ YETKİSİ GEREKTİREN ROTALAR
// ==================================================
Route::middleware(InventoryBranchAccess::class)->group(function () {

    // CİHAZ VE KALİBRASYON YÖNETİMİ
    Route::controller(DeviceController::class)->prefix('devices')->name('devices.')->group(function() {
        Route::get('/search', 'search')->name('search');

        Route::post('/{device}/maintenance', 'addMaintenance')->name('add_maintenance');
        Route::post('/{device}/calibration', 'addCalibration')->name('add_calibration');
        Route::put('/maintenance/{id}', 'updateMaintenance')->name('update_maintenance');
        Route::delete('/maintenance/{id}', 'deleteMaintenance')->name('delete_maintenance');
        Route::put('/calibration/{id}', 'updateCalibration')->name('update_calibration');
        Route::delete('/calibration/{id}', 'deleteCalibration')->name('delete_calibration');
        
        Route::get('/{id}/qc-report', 'qcReport')->name('qc_report');
    });

    Route::resource('devices', DeviceController::class)->except(['store']); 
    Route::post('devices', [DeviceController::class, 'store'])->name('devices.store');


    // MALZEME, STOK VE ENVANTER
    Route::get('/materials/chemical-report', [MaterialController::class, 'chemicalReport'])->name('materials.chemicalReport');
    Route::get('/materials-movements', [MaterialController::class, 'stockMovements'])->name('materials.movements');
    Route::patch('/materials/{id}/toggle', [MaterialController::class, 'toggleStatus'])->name('materials.toggle');
    Route::get('materials/search', [MaterialController::class, 'search'])->name('materials.search');

    Route::resource('materials', MaterialController::class);

    Route::prefix('inventory')->name('inventory.')->group(function() {
        Route::get('/create/{material_id}', [InventoryController::class, 'create'])->name('create');
        Route::post('/store', [InventoryController::class, 'store'])->name('store');
        Route::get('/decrement/{material_id}', [InventoryController::class, 'createDecrement'])->name('decrement');
        Route::post('/decrement', [InventoryController::class, 'storeDecrement'])->name('store-decrement');
    });

    Route::controller(InventoryCountController::class)->prefix('inventory-count')->name('inventory-count.')->group(function() {
        Route::get('/', 'index')->name('index');
        Route::post('/sync', 'sync')->name('sync');
    });

});