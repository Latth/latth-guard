<?php

use App\Http\Controllers\APIController;
use App\Http\Middleware\AuthenticateApiKey;
use Illuminate\Support\Facades\Route;

// Mağazaların sunucuları tek IP'den gelir; sınır bu yüzden web'den yüksek.
// Sınır doğrulamadan önce gelir: geçersiz anahtar denemeleri de sayılır.
Route::middleware(['throttle:120,1,api', AuthenticateApiKey::class])->group(function () {
    Route::post('/auth', [APIController::class, 'auth']);
    Route::post('/create-key', [APIController::class, 'createKey']);
    Route::post('/games', [APIController::class, 'getGames']);
    Route::post('/attach-game', [APIController::class, 'attachGame']);
    Route::post('/account-details', [APIController::class, 'getAccountDetails']);
    Route::post('/get-code', [APIController::class, 'getCode']);
    Route::post('/get-guard-code', [APIController::class, 'getGuardCode']);
    Route::post('/get-2fa-code', [APIController::class, 'get2FACode']);
});
