<?php

use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{service}/slots', [ServiceController::class, 'getAvailableSlots'])->name('services.slots');
Route::post('/bookings', [ServiceController::class, 'storeBooking'])->name('bookings.store');
