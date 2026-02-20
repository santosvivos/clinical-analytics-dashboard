<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AnalyticsController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Clinical Analytics API Endpoints
Route::prefix('kpi')->group(function () {
    Route::get('/overview', [AnalyticsController::class, 'getKpis']);
    Route::get('/acuity', [AnalyticsController::class, 'getAcuityBreakdown']);
    Route::get('/waits', [AnalyticsController::class, 'getWaitTimesByAcuity']);
    Route::get('/encounters', [AnalyticsController::class, 'getEncounters']);

    // CSV Simulation Endpoints
    Route::get('/generate', [AnalyticsController::class, 'generateMockCsv']);
    Route::post('/clear', [AnalyticsController::class, 'clearDatabase']);
    Route::post('/upload', [AnalyticsController::class, 'uploadCsv']);
});
