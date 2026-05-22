<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\SocialController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\ResourceController;
use App\Http\Controllers\Api\VpsMetricsController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\AppManagementController;

Route::middleware('throttle:api')->group(function () {
    Route::prefix('app')->group(function () {
        Route::post('/version-check', [AppManagementController::class, 'checkVersion'])->name('api.app.version-check');
        Route::get('/maintenance-status', [AppManagementController::class, 'maintenanceStatus'])->name('api.app.maintenance-status');
        Route::get('/latest-version', [AppManagementController::class, 'latestVersion'])->name('api.app.latest-version');
        Route::get('/supported-versions', [AppManagementController::class, 'supportedVersions'])->name('api.app.supported-versions');
    });

    Route::middleware('guest')->group(function () {
        Route::post('/signup', [AuthController::class, 'signup'])->name('api.signup');
        Route::post('/login', [AuthController::class, 'login'])->name('api.login');

        Route::post('/login/google', [SocialController::class, 'google'])->name('api.login.google');
        Route::post('/login/apple', [SocialController::class, 'apple'])->name('api.login.apple');

        Route::post('/email/resend-verification', [AccountController::class, 'resendEmail'])->name('api.verify.resend')->middleware('throttle:6,1');
        Route::post('/forgot-password', [AccountController::class, 'sendResetLink'])->name('api.password.reset')->middleware('throttle:6,1');

        Route::get('/web/servers', [ResourceController::class, 'webServers'])->name('api.web.servers');
    });

    Route::middleware(['auth:sanctum', 'authorized', 'check.app.version'])->group(function () {
        Route::get('/user', [UserController::class, 'user'])->name('api.user');
        Route::post('/user/update', [UserController::class, 'updateProfile'])->name('api.profile.update');
        Route::post('/user/update-password', [UserController::class, 'updatePassword'])->name('api.profile.update.password');
        Route::delete('/user/delete', [UserController::class, 'deleteAccount'])->name('api.profile.delete');
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

        Route::get('/subscription/active', [SubscriptionController::class, 'current'])->name('api.subscription.active');
        Route::get('/subscription/history', [SubscriptionController::class, 'history'])->name('api.subscription.history');
        Route::post('/subscription/subscribe', [SubscriptionController::class, 'subscribe'])->name('api.subscription.subscribe');

        Route::get('/servers', [ResourceController::class, 'servers'])->name('api.servers');
        Route::get('/nearest-server', [ResourceController::class, 'nearestServer']);
        Route::post('/vpn/register-client', [ResourceController::class, 'registerClient'])->name('api.vpn.register-client');

        Route::get('/tickets', [TicketController::class, 'index'])->name('api.tickets.index');
        Route::get('/ticket/{id}', [TicketController::class, 'show'])->name('api.tickets.show');
        Route::post('/ticket/create', [TicketController::class, 'store'])->name('api.tickets.store');
        Route::post('/ticket/{ticketId}/reply', [TicketController::class, 'reply'])->name('api.tickets.reply');
        Route::post('/ticket/{ticketId}/close', [TicketController::class, 'close'])->name('api.tickets.close');
        Route::post('/tickets/{ticketId}/priority', [TicketController::class, 'priority'])->name('api.tickets.priority');
        Route::delete('/ticket/{ticketId}/delete', [TicketController::class, 'destroy'])->name('api.tickets.delete');
    });

    Route::middleware('monitoring.token')->prefix('vps')->group(function () {
        Route::get('/dashboard', [VpsMetricsController::class, 'dashboard'])->name('api.vps.dashboard');
        Route::get('/overview', [VpsMetricsController::class, 'overview'])->name('api.vps.overview');
        Route::post('/compare', [VpsMetricsController::class, 'compareServers'])->name('api.vps.compare');
        Route::get('/servers/{server}/metrics', [VpsMetricsController::class, 'serverMetrics'])->name('api.vps.server.metrics');
        Route::get('/servers/{server}/live', [VpsMetricsController::class, 'liveMetrics'])->name('api.vps.server.live');
    });
    
    Route::get('/connected-users', [ResourceController::class, 'allConnectedUsers'])->name('api.vps.connected-users');
    
    Route::get('/notifications', [ResourceController::class, 'notifications'])->name('api.notifications');
    Route::post('/feedback/store', [ResourceController::class, 'addFeedback'])->name('api.feedback.add');
    Route::get('/plans', [ResourceController::class, 'plans']);
    Route::get('/options', [ResourceController::class, 'options']);
});