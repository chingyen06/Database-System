<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\Api\CategoryController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\GameController;

Route::get('/health', [HealthController::class, 'check']);

Route::get('/games', [GameController::class, 'index']);
Route::get('/games/{id}', [GameController::class, 'show']);

Route::get('/categories', [CategoryController::class, 'index']);
