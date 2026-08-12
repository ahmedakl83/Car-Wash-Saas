<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ManagerController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\CustomerController;

// Auth Routes
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register/customer', [AuthController::class, 'registerCustomer']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Manager Routes
    Route::prefix('manager')->group(function () {
        Route::get('/stats', [ManagerController::class, 'stats']);
        Route::get('/employees', [ManagerController::class, 'getEmployees']);
        Route::post('/employees', [ManagerController::class, 'addEmployee']);
        Route::get('/services', [ManagerController::class, 'getServices']);
        Route::post('/services', [ManagerController::class, 'addService']);
        Route::post('/notify-customers', [ManagerController::class, 'notifyCustomers']);
        Route::get('/reports/orders', [\App\Http\Controllers\Api\ReportController::class, 'exportOrders']);
    });

    // Employee Routes
    Route::prefix('employee')->group(function () {
        Route::get('/search-vehicle', [EmployeeController::class, 'searchVehicle']);
        Route::post('/orders', [EmployeeController::class, 'createOrder']);
        Route::post('/orders/{order}/status', [EmployeeController::class, 'updateOrderStatus']);
    });

    // Customer Routes
    Route::prefix('customer')->group(function () {
        Route::get('/vehicles', [CustomerController::class, 'myVehicles']);
        Route::post('/vehicles', [CustomerController::class, 'addVehicle']);
        Route::get('/orders', [CustomerController::class, 'myOrders']);
        Route::post('/orders/{order}/rate', [CustomerController::class, 'rateOrder']);
    });
});
