<?php

use App\Http\Controllers\Api\AboutController;
use App\Http\Controllers\Api\AdminAccountsController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\FriendController;
use App\Http\Controllers\Api\GameController;
use App\Http\Controllers\Api\LibraryController;
use App\Http\Controllers\Api\MerchantController;
use App\Http\Controllers\Api\MerchantLaunchController;
use App\Http\Controllers\Api\MerchantManagerController;
use App\Http\Controllers\Api\OperateRecordController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PlayerController;
use App\Http\Controllers\Api\RecommendationController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\ShopSessionController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\EnsureAdminSession;
use App\Models\Admin;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

Route::get('/health', [HealthController::class, 'check']);
Route::get('/about', [AboutController::class, 'show']);

Route::get('/games', [GameController::class, 'index']);
Route::get('/games/featured', [GameController::class, 'featured']);
Route::get('/games/rankings', [GameController::class, 'rankings']);
Route::get('/games/{id}', [GameController::class, 'show'])
    ->whereNumber('id');

Route::get('/categories', [CategoryController::class, 'index']);

Route::get('/tags', [TagController::class, 'index']);

Route::get('/reviews', [ReviewController::class, 'latest']);

Route::get('/merchants', [MerchantController::class, 'index']);
Route::get('/merchants/{id}', [MerchantController::class, 'show'])
    ->whereNumber('id');

Route::get('/players', [PlayerController::class, 'index']);
Route::get('/players/{id}', [PlayerController::class, 'show'])
    ->whereNumber('id');

Route::post('/register', [RegisterController::class, 'store'])
    ->middleware('throttle:5,1');

Route::post('/shop/session', [ShopSessionController::class, 'storePlayer'])
    ->middleware('throttle:10,1');

Route::post('merchant/session', [ShopSessionController::class, 'storeMerchant'])
    ->middleware('throttle:10,1');

Route::post('/admin/session', [ShopSessionController::class, 'storeAdmin'])
    ->middleware('throttle:5,1,admin-login');

Route::middleware(['auth:sanctum', CheckAbilities::class.':shop'])->group(function () {
    Route::delete('/shop/session', [ShopSessionController::class, 'destroy']);
    Route::get('/friends', [FriendController::class, 'index']);
    Route::post('/friends/{id}', [FriendController::class, 'store'])->whereNumber('id');
    Route::patch('/friends/{id}', [FriendController::class, 'accept'])->whereNumber('id');
    Route::delete('/friends/{id}', [FriendController::class, 'destroy'])->whereNumber('id');
    Route::get('/players/{id}/library', [LibraryController::class, 'show'])->whereNumber('id');
    Route::get('/players/{id}/library/games', [LibraryController::class, 'games'])->whereNumber('id');
    Route::get('/recommendations', [RecommendationController::class, 'index']);
    Route::get('/recommendations/friends', [RecommendationController::class, 'friends']);
    Route::get('/preferences', [RecommendationController::class, 'preferences']);
    Route::get('/cart', [CartController::class, 'show']);
    Route::put('/cart/games/{gameId}', [CartController::class, 'store'])
        ->whereNumber('gameId');
    Route::delete('/cart/games/{gameId}', [CartController::class, 'destroy'])
        ->whereNumber('gameId');
    Route::post('/cart/checkout', [CartController::class, 'checkout']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{id}', [OrderController::class, 'show'])
        ->whereNumber('id');
    Route::get('/reviews/mine', [ReviewController::class, 'mine']);
    Route::post('/games/{game}/reviews', [ReviewController::class, 'store'])
        ->whereNumber('game');
    Route::patch('/reviews/{review}', [ReviewController::class, 'update'])
        ->whereNumber('review');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])
        ->whereNumber('review');
});

Route::middleware(['auth:sanctum', CheckAbilities::class.':merchant'])->group(function () {
    Route::delete('/merchant/session', [ShopSessionController::class, 'destroy']);
    Route::get('/merchant/manager', [MerchantManagerController::class, 'show']);
    Route::patch('/merchant/manager', [MerchantManagerController::class, 'update']);
    Route::get('/merchant/games', [MerchantLaunchController::class, 'index']);
    Route::post('/merchant/games', [MerchantLaunchController::class, 'store']);
    Route::patch('/merchant/games/{id}', [MerchantLaunchController::class, 'update'])->whereNumber('id');
    Route::get('/merchant/games/{id}/media', [MerchantLaunchController::class, 'media'])->whereNumber('id');
    Route::post('/merchant/games/{id}/media', [MerchantLaunchController::class, 'storeMedia'])->whereNumber('id');
    Route::patch('/merchant/games/{id}/media/{urlNo}', [MerchantLaunchController::class, 'updateMedia'])
        ->whereNumber(['id', 'urlNo']);
    Route::delete('/merchant/games/{id}/media/{urlNo}', [MerchantLaunchController::class, 'destroyMedia'])
        ->whereNumber(['id', 'urlNo']);
});

Route::middleware(['auth:sanctum', CheckForAnyAbility::class.':shop,merchant'])->group(function () {
    Route::get('/support/reports', [ReportController::class, 'index']);
    Route::post('/support/reports', [ReportController::class, 'store']);
});

Route::middleware(['auth:sanctum', EnsureAdminSession::class])->group(function () {
    Route::delete('/admin/session', [ShopSessionController::class, 'destroy']);
    Route::get('/admin/operate-records', [OperateRecordController::class, 'index']);
    Route::get('/admin/operate-records/{id}', [OperateRecordController::class, 'show'])->whereNumber('id');
    Route::get('/admin/reports', [ReportController::class, 'adminIndex']);
    Route::get('/admin/reports/{id}', [ReportController::class, 'adminShow'])->whereNumber('id');
    Route::patch('/admin/reports/{id}', [ReportController::class, 'adminUpdate'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', EnsureAdminSession::class.':'.Admin::SUPER_ADMIN])->group(function () {
    Route::get('/admin/accounts', [AdminAccountsController::class, 'index']);
    Route::patch('/admin/accounts/{id}', [AdminAccountsController::class, 'update'])->whereNumber('id');
});

Route::get('games/{game}/reviews', [ReviewController::class, 'index'])
    ->whereNumber('game');
