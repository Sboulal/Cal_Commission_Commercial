<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SalespersonController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CommissionRuleController;
use App\Http\Controllers\SalesObjectiveController;
use App\Http\Controllers\ValidationController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\MyCommissionController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::get('/sales', [SaleController::class, 'index']);
    Route::post('/sales', [SaleController::class, 'store']);
    Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancel']);

    Route::get('/salespeople', [SalespersonController::class, 'index']);
    Route::get('/products', [ProductController::class, 'index']);
Route::post('/products', [ProductController::class, 'store']);
Route::put('/products/{product}', [ProductController::class, 'update']);
Route::delete('/products/{product}', [ProductController::class, 'destroy']);
Route::get('/commission-rules', [CommissionRuleController::class, 'index']);
Route::post('/commission-rules', [CommissionRuleController::class, 'store']);
Route::put('/commission-rules/{commissionRule}', [CommissionRuleController::class, 'update']);
Route::delete('/commission-rules/{commissionRule}', [CommissionRuleController::class, 'destroy']);
Route::get('/objectives', [SalesObjectiveController::class, 'index']);
Route::post('/objectives', [SalesObjectiveController::class, 'store']);
Route::put('/objectives/{salesObjective}', [SalesObjectiveController::class, 'update']);
Route::delete('/objectives/{salesObjective}', [SalesObjectiveController::class, 'destroy']);
Route::get('/commissions/validation', [ValidationController::class, 'index']);
Route::post('/commissions/periods/{period}/recalculate', [ValidationController::class, 'recalculate']);
Route::post('/commissions/periods/{period}/validate', [ValidationController::class, 'validatePeriod']);
Route::get('/salespeople', [SalespersonController::class, 'index']);
Route::post('/salespeople', [SalespersonController::class, 'store']);
Route::put('/salespeople/{salesperson}', [SalespersonController::class, 'update']);
Route::delete('/salespeople/{salesperson}', [SalespersonController::class, 'destroy']);
Route::get('/account', [AccountController::class, 'show']);
Route::put('/account/profile', [AccountController::class, 'updateProfile']);
Route::put('/account/password', [AccountController::class, 'updatePassword']);
Route::get('/my-commissions', [MyCommissionController::class, 'index']);

});