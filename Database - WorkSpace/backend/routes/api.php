<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\GameController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\MerchantController;
use App\Http\Controllers\Api\PlayerController;
use App\Http\Controllers\Api\LibraryController;

Route::get('/health', [HealthController::class, 'check']);

Route::get('/games', [GameController::class, 'index']);
Route::get('/games/featured', [GameController::class, 'featured']);
Route::get('/games/{id}', [GameController::class, 'show'])
    ->whereNumber('id');

Route::get('/categories', [CategoryController::class, 'index']);

Route::get('/tags', [TagController::class, 'index']);

Route::get('/merchants', [MerchantController::class, 'index']);
Route::get('/merchants/{id}', [MerchantController::class, 'show'])
    ->whereNumber('id');

Route::get('/players', [PlayerController::class, 'index']);
Route::get('/players/{id}', [PlayerController::class, 'show'])
    ->whereNumber('id');

Route::get('/players/{id}/library', [LibraryController::class, 'show'])
    ->whereNumber('id');
Route::get('/players/{id}/library/games', [LibraryController::class, 'games'])
    ->whereNumber('id');
