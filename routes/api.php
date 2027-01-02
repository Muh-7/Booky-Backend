<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\BorrowRequestController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\NotificationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// for anyone
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// for authenticated users
Route::middleware('auth:sanctum')->group(function () {
    
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', fn (Request $request) => $request->user());


    //showing books
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/books', [BookController::class, 'index']);
    Route::get('/books/{book}', [BookController::class, 'show']);


    //Borrow-request
    Route::get('/borrow-requests', [BorrowRequestController::class, 'index']);
    Route::post('/borrow-requests', [BorrowRequestController::class, 'store']);
    Route::patch('/borrow-requests/{borrowRequest}/status', [BorrowRequestController::class, 'updateStatus']);

    //Favorite
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/favorites/{book}', [FavoriteController::class, 'store']);
    Route::delete('/favorites/{book}', [FavoriteController::class, 'destroy']);


    //Notification
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
});





// Library Owner
Route::middleware(['auth:sanctum', 'owner'])->group(function () {

    Route::post('/books', [BookController::class, 'store']);
    
    Route::patch('/borrow-requests/{borrowRequest}/payment', [BorrowRequestController::class, 'updatePayment']);
    Route::patch('/borrow-request-items/{item}/return', [BorrowRequestController::class, 'returnItem']);

    
    Route::get('/reports/summary', [ReportController::class, 'summary']);
    Route::get('/reports/top-books', [ReportController::class, 'topBooks']);
});
