<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1'); # 5 tries per minute then gave a 429 error code
Route::post('/logout', [AuthController::class, 'logout'])
->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'owner'])->group(function () {
    Route::get('/owner-test', fn () => response()->json(['message' => 'Welcome owner']));
});

Route::post('/books', [BookController::class, 'store']);

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
