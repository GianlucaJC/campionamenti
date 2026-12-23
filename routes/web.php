<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\OperatorCatalogController;
use App\Http\Controllers\OperatorPdfRevisionController;
use App\Http\Controllers\ProductionPdfRevisionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Accessibile da admin e operatore (sola lettura dashboard)
Route::middleware(['auth', 'role:admin,operatore'])->group(function () {
    Route::get('/', [MonitoringController::class, 'index'])->name('monitoraggi.index');
    Route::get('/monitoraggi/sessions/{session}/production-pdf', [MonitoringController::class, 'downloadProductionSessionPdf'])
        ->name('monitoraggi.sessions.production-pdf');
    Route::get('/monitoraggi/checks/{check}/operator-pdf', [MonitoringController::class, 'downloadOperatorCheckPdf'])
        ->name('monitoraggi.checks.operator-pdf');
    Route::get('/monitoraggi/checks/{check}/water-pdf', [MonitoringController::class, 'downloadWaterCheckPdf'])
        ->name('monitoraggi.checks.water-pdf');
});

// Accessibile solo da operatore (inserimento campionamento)
Route::middleware(['auth', 'role:operatore'])->group(function () {
    Route::put('/monitoraggi/sessions/{session}', [MonitoringController::class, 'updateSamplingSession'])
        ->name('monitoraggi.sessions.update');
    Route::post('/monitoraggi/sessions/{session}/phase', [MonitoringController::class, 'updateSamplingSessionPhase'])
        ->name('monitoraggi.sessions.phase.update');
    Route::post('/monitoraggi/{section}/checks', [MonitoringController::class, 'store'])
        ->name('monitoraggi.checks.store');
    Route::patch('/monitoraggi/{section}/checks/{check}', [MonitoringController::class, 'updateCheck'])
        ->name('monitoraggi.checks.update');
});

// Accessibile solo da admin (gestione struttura)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::post('/monitoraggi/production-pdf-revisions', [ProductionPdfRevisionController::class, 'store'])->name('monitoraggi.production-pdf-revisions.store');
    Route::get('/monitoraggi/production-pdf-revisions/{revision}', [ProductionPdfRevisionController::class, 'download'])->whereNumber('revision')->name('monitoraggi.production-pdf-revisions.download');
    Route::post('/monitoraggi/operator-pdf-revisions', [OperatorPdfRevisionController::class, 'store'])->name('monitoraggi.operator-pdf-revisions.store');
    Route::get('/monitoraggi/operator-pdf-revisions/{revision}', [OperatorPdfRevisionController::class, 'download'])->whereNumber('revision')->name('monitoraggi.operator-pdf-revisions.download');
    Route::post('/monitoraggi/operator-catalog/operators', [OperatorCatalogController::class, 'storeOperator'])->name('monitoraggi.operator-catalog.operators.store');
    Route::delete('/monitoraggi/operator-catalog/operators', [OperatorCatalogController::class, 'deleteOperator'])->name('monitoraggi.operator-catalog.operators.delete');
    Route::post('/monitoraggi/operator-catalog/uniforms', [OperatorCatalogController::class, 'storeUniform'])->name('monitoraggi.operator-catalog.uniforms.store');
    Route::delete('/monitoraggi/operator-catalog/uniforms', [OperatorCatalogController::class, 'deleteUniform'])->name('monitoraggi.operator-catalog.uniforms.delete');
    Route::post('/monitoraggi/operator-catalog/sections', [OperatorCatalogController::class, 'storeSection'])->name('monitoraggi.operator-catalog.sections.store');
    Route::delete('/monitoraggi/operator-catalog/sections', [OperatorCatalogController::class, 'deleteSection'])->name('monitoraggi.operator-catalog.sections.delete');
    Route::delete('/monitoraggi/checks/{check}', [MonitoringController::class, 'deleteCheck'])
        ->name('monitoraggi.checks.delete');
    Route::post('/monitoraggi/checks/{check}/responsible-signature', [MonitoringController::class, 'signResponsible'])
        ->name('monitoraggi.checks.responsible-signature');
    Route::post('/monitoraggi/checks/{check}/reopen', [MonitoringController::class, 'reopenResponsible'])
        ->name('monitoraggi.checks.reopen');
    Route::patch('/monitoraggi/checks/{check}/restore', [MonitoringController::class, 'restoreCheck'])
        ->withTrashed()
        ->name('monitoraggi.checks.restore');
    Route::delete('/monitoraggi/checks/{check}/permanent', [MonitoringController::class, 'permanentlyDeleteSession'])
        ->withTrashed()
        ->name('monitoraggi.checks.permanent-delete');
    Route::post('/monitoraggi/sections', [MonitoringController::class, 'storeSection'])
        ->name('monitoraggi.sections.store');
    Route::patch('/monitoraggi/sections/{section}', [MonitoringController::class, 'updateSection'])
        ->name('monitoraggi.sections.update');
    Route::patch('/monitoraggi/sections/{section}/move', [MonitoringController::class, 'moveSection'])
        ->name('monitoraggi.sections.move');
    Route::patch('/monitoraggi/{section}/visibility', [MonitoringController::class, 'updateSectionVisibility'])
        ->name('monitoraggi.sections.visibility');
    Route::post('/monitoraggi/{section}/points', [MonitoringController::class, 'storePoint'])
        ->name('monitoraggi.points.store');
    Route::patch('/monitoraggi/{section}/points/{point}', [MonitoringController::class, 'updatePoint'])
        ->name('monitoraggi.points.update');
    Route::patch('/monitoraggi/{section}/points/{point}/move', [MonitoringController::class, 'movePoint'])
        ->name('monitoraggi.points.move');
    Route::post('/monitoraggi/{section}/departments', [MonitoringController::class, 'storeDepartment'])
        ->name('monitoraggi.departments.store');
    Route::patch('/monitoraggi/{section}/departments/{department}', [MonitoringController::class, 'updateDepartment'])
        ->name('monitoraggi.departments.update');
    Route::patch('/monitoraggi/{section}/departments/{department}/restore', [MonitoringController::class, 'restoreDepartment'])
        ->withTrashed()
        ->name('monitoraggi.departments.restore');
    Route::patch('/monitoraggi/{section}/departments/{department}/move', [MonitoringController::class, 'moveDepartment'])
        ->name('monitoraggi.departments.move');
});
