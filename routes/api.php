<?php


use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AdminAuthController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\BookingsController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FAQController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReviewController;

Route::get('/ping', function () {
    return response()->json(['message' => 'API working ']);
});


Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::post('/admin/register', [AdminAuthController::class, 'register']);
Route::post('/admin/login', [AdminAuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::apiResource('cars', CarController::class)->only(['index', 'show']);
//categories?category=2&min_price=100&max_price=300&from=2025-09-01&to=2025-09-05
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/cars/{car}/reviews', [ReviewController::class, 'index']);
Route::get('/cars/{car}/availability', [CarController::class, 'availability']);
Route::get('/faqs', [FAQController::class, 'index']);
Route::get('/faqs/{faq}', [FAQController::class, 'show']);
Route::get('/pages', [PageController::class, 'index']);
Route::get('/pages/{page}', [PageController::class, 'show']);
Route::middleware(['auth:sanctum', 'isAdmin'])->group(function () {
    Route::post('/cars', [CarController::class, 'store']);
    Route::put('/cars/{car}', [CarController::class, 'update']);
    Route::delete('/cars/{car}', [CarController::class, 'destroy']);
    Route::get('/admin/bookings', [BookingsController::class, 'allBookings']);
    Route::put('/admin/bookings/{id}/status', [BookingsController::class, 'changeStatus']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::put('/categories/{id}', [CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);
    Route::get('/admin/bookings/stats', [BookingsController::class, 'bookingsStats']);
    Route::get('/admin/bookings/earnings', [BookingsController::class, 'totalEarnings']);
    Route::get('/admin/bookings/most-booked-car', [BookingsController::class, 'mostBookedCar']);
    Route::get('/admin/cars/stats', [BookingsController::class, 'carsStats']);
    Route::post('/faqs', [FAQController::class, 'store']);
    Route::put('/faqs/{faq}', [FAQController::class, 'update']);
    Route::delete('/faqs/{faq}', [FAQController::class, 'destroy']);
    Route::post('/pages', [PageController::class, 'store']);
    Route::put('/pages/{page}', [PageController::class, 'update']);
    Route::delete('/pages/{page}', [PageController::class, 'destroy']);

});
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/bookings', [BookingsController::class, 'index']);  
    Route::get('/bookings/{id}', [BookingsController::class, 'show']); 
    Route::post('/bookings', [BookingsController::class, 'store']); 
    Route::put('/bookings/{id}', [BookingsController::class, 'update']); 
    Route::put('/bookings/{id}/cancel', [BookingsController::class, 'cancel']); 
    Route::post('/reviews', [ReviewController::class, 'store']);
});