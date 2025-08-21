<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:api')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::group(['prefix' => 'auth'], function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('refresh', [AuthController::class, 'refresh']);
    Route::post('me', [AuthController::class, 'me']);
});

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/me', [AuthController::class, 'me'])->middleware('auth:api');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:api');
});

Route::middleware(['auth:api'])->group(function () {
    // hanya admin
    Route::get('/admin-only', function () {
        return "Hello Admin!";
    })->middleware('role:admin');

    // hanya organizer
    Route::get('/organizer-only', function () {
        return "Hello Organizer!";
    })->middleware('role:organizer');

    // admin atau organizer
    Route::get('/both', function () {
        return "Hello Admin or Organizer!";
    })->middleware('role:admin,organizer');

    // contoh event CRUD (nanti Step 4 kita buat EventController)
    Route::apiResource('events', EventController::class)->middleware('role:admin,organizer');
});

Route::get('/health', fn() => response()->json(['status'=>'ok']));

// Public event list/detail
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{id}', [EventController::class, 'show']);

// Auth
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');
    Route::get('/me', [AuthController::class, 'me'])->middleware('auth:api');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:api');
});

// Protected event mutations (admin/organizer)
Route::middleware(['auth:api', 'role:admin,organizer'])->group(function () {
    Route::post('/events', [EventController::class, 'store']);
    Route::put('/events/{id}', [EventController::class, 'update']);
    Route::delete('/events/{id}', [EventController::class, 'destroy']);
});

Route::middleware('auth:api')->group(function () {
    Route::apiResource('events', EventController::class)
        ->except(['index', 'show'])
        ->middleware('role:admin,organizer');
});

// public routes
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{id}', [EventController::class, 'show']);

Route::get('/ping', function () {
    return response()->json(['message' => 'API is working']);
});
