<?php

use App\Http\Controllers\Api\Extension\ExtensionProxyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Chrome extension proxy API (isolated from mobile app routes)
|--------------------------------------------------------------------------
*/

Route::middleware(['throttle:api'])->prefix('extension')->group(function () {

    Route::middleware('proxy.node')->post('/proxy/node/validate', [ExtensionProxyController::class, 'validateNodeCredential'])
        ->name('api.extension.proxy.node.validate');

    Route::middleware(['auth:sanctum', 'authorized', 'extension.client'])->prefix('proxy')->group(function () {
        Route::get('/servers', [ExtensionProxyController::class, 'servers'])->name('api.extension.proxy.servers');
        Route::post('/connect', [ExtensionProxyController::class, 'connect'])->name('api.extension.proxy.connect');
        Route::post('/disconnect', [ExtensionProxyController::class, 'disconnect'])->name('api.extension.proxy.disconnect');
        Route::post('/heartbeat', [ExtensionProxyController::class, 'heartbeat'])->name('api.extension.proxy.heartbeat');
        Route::post('/refresh', [ExtensionProxyController::class, 'refresh'])->name('api.extension.proxy.refresh');
    });
});
