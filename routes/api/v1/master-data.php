<?php

use App\Http\Controllers\Api\V1\Inventory\StockController;
use App\Http\Controllers\Api\V1\Inventory\StockTransferController;
use App\Http\Controllers\Api\V1\MasterData\CategoryController;
use App\Http\Controllers\Api\V1\MasterData\CustomerController;
use App\Http\Controllers\Api\V1\MasterData\ModifierGroupController;
use App\Http\Controllers\Api\V1\MasterData\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('master-data')->name('master-data.')->group(function () {
    Route::apiResource('customers', CustomerController::class)->middleware('feature:master-data.customers');
    Route::apiResource('categories', CategoryController::class)->middleware('feature:master-data.categories');
    Route::apiResource('modifier-groups', ModifierGroupController::class)->middleware('feature:business.modifiers');

    Route::middleware('feature:master-data.products')->group(function () {
        Route::apiResource('products', ProductController::class);
        Route::post('products/{product}/image', [ProductController::class, 'uploadImage'])->name('products.image.store');
        Route::delete('products/{product}/image', [ProductController::class, 'deleteImage'])->name('products.image.destroy');
    });
});

Route::prefix('inventory')->name('inventory.')->middleware('feature:inventory.stock')->group(function () {
    Route::get('stock', [StockController::class, 'index'])->name('stock.index');
    Route::get('stock/summary', [StockController::class, 'summary'])->name('stock.summary');
    Route::get('movements', [StockController::class, 'movements'])->name('movements.index');
    Route::post('adjustments', [StockController::class, 'adjust'])->name('adjustments.store');
    Route::post('batch-opname', [StockController::class, 'batchOpname'])->middleware('feature:business.batch-expiry')->name('batch-opname.store');
    Route::get('products/{product}/batches', [StockController::class, 'batches'])->middleware('feature:business.batch-expiry')->name('batches.index');
    Route::get('expiring', [StockController::class, 'expiring'])->middleware(['feature:business.batch-expiry', 'pro'])->name('expiring.index');

    Route::middleware('feature:inventory.transfer')->prefix('transfers')->name('transfers.')->group(function () {
        Route::get('/', [StockTransferController::class, 'index'])->name('index');
        Route::post('/', [StockTransferController::class, 'store'])->name('store');
        Route::get('{transfer}', [StockTransferController::class, 'show'])->name('show');
        Route::post('{transfer}/cancel', [StockTransferController::class, 'cancel'])->name('cancel');
    });
});
