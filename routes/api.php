<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TaxpayerController;
use App\Http\Controllers\InvoiceController;

Route::prefix('v1')->group(function () {
    // Taxpayer Routes
    Route::post('/taxpayers', [TaxpayerController::class, 'store']);
    Route::get('/taxpayers/{id}', [TaxpayerController::class, 'show']);
    Route::put('/taxpayers/{id}', [TaxpayerController::class, 'update']);
    Route::get('/taxpayers', [TaxpayerController::class, 'index']);
    Route::delete('/taxpayers/{id}', [TaxpayerController::class, 'destroy']);

    // Invoice Routes
    Route::post('/invoices', [InvoiceController::class, 'store']);
    Route::get('/invoices', [InvoiceController::class, 'list']);
    Route::get('/invoices/{id}', [InvoiceController::class, 'show']);
    Route::put('/invoices/{id}', [InvoiceController::class, 'update']);
    Route::post('/invoices/{id}/submit', [InvoiceController::class, 'submit']);
    Route::post('/invoices/{id}/cancel', [InvoiceController::class, 'cancel']);
});