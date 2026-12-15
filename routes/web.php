<?php

use App\Http\Controllers\Admin\ApiClientController;
use App\Http\Controllers\Admin\KusukaEnrichmentController;
use App\Http\Controllers\Admin\MasterWilayahController;
use App\Http\Controllers\Admin\MonthlyScheduleController;
use App\Http\Controllers\Admin\MonthlyTemplateController;
use App\Http\Controllers\Admin\QuarterlyTemplateController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MonthlyDataController;
use App\Http\Controllers\MonthlyUploadController;
use App\Http\Controllers\Pusat\QuarterlySubmissionController;
use App\Http\Controllers\Pusat\QuarterlyTemplateDownloadController;
use App\Http\Controllers\Pusat\QuarterlyWorkingFileController;
use App\Http\Controllers\QuarterlyDataController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::middleware('role:admin,pusat,viewer')->group(function () {
        Route::get('/monthly-data', [MonthlyDataController::class, 'index'])->name('monthly-data.index');
        Route::get('/monthly-data/options', [MonthlyDataController::class, 'options'])->name('monthly-data.options');
        Route::get('/monthly-data/export', [MonthlyDataController::class, 'export'])->name('monthly-data.export');
    });

    Route::middleware('role:admin,pusat')->group(function () {
        Route::get('/quarterly-data', [QuarterlyDataController::class, 'index'])->name('quarterly-data.index');
        Route::get('/quarterly-data/options', [QuarterlyDataController::class, 'options'])->name('quarterly-data.options');
        Route::get('/quarterly-data/export', [QuarterlyDataController::class, 'export'])->name('quarterly-data.export');
    });

    Route::view('/admin-area', 'role-check', ['area' => 'Admin'])->middleware('role:admin')->name('admin.area');
    Route::view('/pusat-area', 'role-check', ['area' => 'Pusat'])->middleware('role:pusat')->name('pusat.area');
    Route::view('/viewer-area', 'role-check', ['area' => 'Viewer'])->middleware('role:viewer')->name('viewer.area');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except('show');
        Route::resource('api-clients', ApiClientController::class)->except('show')->parameters(['api-clients' => 'apiClient']);
        Route::get('wilayah', [MasterWilayahController::class, 'index'])->name('wilayah.index');
        Route::post('wilayah', [MasterWilayahController::class, 'update'])->name('wilayah.update');
        Route::get('templates/monthly', [MonthlyTemplateController::class, 'index'])->name('templates.monthly.index');
        Route::post('templates/monthly', [MonthlyTemplateController::class, 'store'])->name('templates.monthly.store');
        Route::get('templates/quarterly', [QuarterlyTemplateController::class, 'index'])->name('templates.quarterly.index');
        Route::post('templates/quarterly', [QuarterlyTemplateController::class, 'store'])->name('templates.quarterly.store');
        Route::get('monthly-schedule', [MonthlyScheduleController::class, 'index'])->name('monthly-schedule.index');
        Route::post('monthly-schedule/{monthlyPeriod}/extend', [MonthlyScheduleController::class, 'extend'])->name('monthly-schedule.extend');
        Route::get('monthly-template', [MonthlyUploadController::class, 'index'])->name('monthly-template.index');
        Route::get('monthly-template/download', [MonthlyUploadController::class, 'download'])->name('monthly-template.download');
        Route::post('monthly-submissions', [MonthlyUploadController::class, 'store'])->name('monthly-submissions.store');
        Route::get('monthly-submissions/{submission}/working-file', [MonthlyUploadController::class, 'workingFile'])->name('monthly-submissions.working-file');
        Route::get('kusuka-enrichment', [KusukaEnrichmentController::class, 'index'])->name('kusuka-enrichment.index');
        Route::post('kusuka-enrichment/retry', [KusukaEnrichmentController::class, 'retry'])->name('kusuka-enrichment.retry');
    });

    Route::prefix('pusat')->name('pusat.')->middleware('role:pusat')->group(function () {
        Route::get('monthly-template', [MonthlyUploadController::class, 'index'])->name('monthly-template.index');
        Route::get('monthly-template/download', [MonthlyUploadController::class, 'download'])->name('monthly-template.download');
        Route::post('monthly-submissions', [MonthlyUploadController::class, 'store'])->name('monthly-submissions.store');
        Route::get('monthly-submissions/{submission}/working-file', [MonthlyUploadController::class, 'workingFile'])->name('monthly-submissions.working-file');
        Route::get('quarterly-template', [QuarterlyTemplateDownloadController::class, 'index'])->name('quarterly-template.index');
        Route::get('quarterly-template/availability', [QuarterlyTemplateDownloadController::class, 'availability'])->name('quarterly-template.availability');
        Route::get('quarterly-template/download', [QuarterlyTemplateDownloadController::class, 'download'])->name('quarterly-template.download');
        Route::post('quarterly-submissions', [QuarterlySubmissionController::class, 'store'])->name('quarterly-submissions.store');
        Route::post('quarterly-submissions/{submission}/recheck-links', [QuarterlyTemplateDownloadController::class, 'recheckLinks'])->name('quarterly-submissions.recheck-links');
        Route::get('quarterly-submissions/{submission}/working-file', QuarterlyWorkingFileController::class)->name('quarterly-submissions.working-file');
    });
});
