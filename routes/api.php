<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\QuarterlyAvailabilityController;
use App\Http\Controllers\Api\QuarterlyDataController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->name('api.auth.login');

Route::middleware('api.client')->prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/triwulan/available', QuarterlyAvailabilityController::class)->name('triwulan.available');
    Route::get('/triwulan/data', QuarterlyDataController::class)->name('triwulan.data');
});
