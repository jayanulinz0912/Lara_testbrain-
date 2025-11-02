<?php
use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::middleware(['role:superadmin', 'platform:mobile'])->prefix('superadmin')->group(function () {
        Route::get('/dashboard', function () {
            return response()->json(['message' => 'SuperAdmin Dashboard']);
        });

    Route::get('/campaigns/pending', [CampaignController::class, 'getPendingCampaigns']);
            Route::patch('/campaigns/{campaign}/status', [CampaignController::class, 'updateStatus']);
    
    });
    Route::middleware(['role:admin', 'platform:web'])->prefix('admin')->group(function () {
        Route::get('/dashboard', function () {
            return response()->json(['message' => 'Admin Dashboard']);
        });
        // Add more admin routes
        Route::post('/campaigns', [CampaignController::class, 'store']);
        Route::get('/campaigns', [CampaignController::class, 'getAdminCampaigns']);

    });
    Route::middleware(['role:client', 'platform:mobile'])->prefix('client')->group(function () {
        Route::get('/dashboard', function () {
            return response()->json(['message' => 'Client Dashboard']);
        });
        // Add more client routes
        Route::get('/campaigns', [CampaignController::class, 'getClientCampaigns']);
 
    });
    Route::get('/campaigns/{campaign}', [CampaignController::class, 'show']);

});
