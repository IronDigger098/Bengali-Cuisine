<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DishController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

// Public
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/dishes', [DishController::class, 'index'])->name('dishes.index');
Route::get('/dishes/{dish:slug}', [DishController::class, 'show'])
    ->name('dishes.show')
    ->where('dish', '^(?!create$)[^/]+$');

// Guest only
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

// Authenticated
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/dishes/create', [DishController::class, 'create'])->name('dishes.create');
    Route::post('/dishes', [DishController::class, 'store'])->name('dishes.store');
    Route::get('/dishes/{dish:slug}/edit', [DishController::class, 'edit'])->name('dishes.edit');
    Route::put('/dishes/{dish:slug}', [DishController::class, 'update'])->name('dishes.update');
    Route::delete('/dishes/{dish:slug}', [DishController::class, 'destroy'])->name('dishes.destroy');

    Route::post('/dishes/{dish:slug}/favorite', [FavoriteController::class, 'toggle'])->name('dishes.favorite');
    Route::post('/dishes/{dish:slug}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
