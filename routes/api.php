<?php

use App\Http\Controllers\Api\AnalyzeSafetyController;
use App\Http\Controllers\Api\V1Controller;
use Illuminate\Support\Facades\Route;

Route::post('/analyze-safety', AnalyzeSafetyController::class)->middleware(['api.token', 'throttle:ai']);

Route::prefix('v1')->middleware(['api.token', 'throttle:api'])->group(function () {
    Route::get('kpis', [V1Controller::class, 'kpis']);
    Route::get('incidents', [V1Controller::class, 'incidents']);
    Route::post('incidents', [V1Controller::class, 'storeIncident']);
    Route::get('capas', [V1Controller::class, 'capas']);
    Route::patch('capas/{id}/status', [V1Controller::class, 'capaStatus'])->whereNumber('id');
    Route::post('analyze-safety', AnalyzeSafetyController::class)->middleware('throttle:ai');
});
