<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\RouterController;
use Illuminate\Support\Facades\Route;

Route::get('/telemetry', [RouterController::class, 'telemetry']);
Route::post('/routers', [RouterController::class, 'store']);
Route::delete('/routers/{router}', [RouterController::class, 'destroy']);
Route::post('/simulate-incident', [AlertController::class, 'simulate']);
Route::post('/incidents/{incident}/acknowledge', [AlertController::class, 'acknowledge']);
Route::post('/alerts/settings', [AlertController::class, 'updateSettings']);
Route::post('/telegram/detect-chat-id', [AlertController::class, 'detectChatId']);
Route::post('/telegram/test', [AlertController::class, 'sendTest']);
Route::post('/telegram/send-report', [AlertController::class, 'sendReport']);
Route::post('/telegram/send-custom', [AlertController::class, 'sendCustom']);
