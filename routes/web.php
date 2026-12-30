<?php

use App\Http\Controllers\Transport\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'transport-departures')->name('home');

Route::view('/salidas', 'transport-departures')->name('transport.departures');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::view('/secretaria', 'transport-office')->middleware('can:manage-transport')->name('transport.office');
    Route::get('/comprobantes/{reference}', ReceiptController::class)->whereUlid('reference')->name('transport.receipts.show');
});

require __DIR__.'/settings.php';
