<?php

use App\Http\Controllers\ShoeController;
use App\Http\Controllers\AdminShoeController;
use App\Http\Middleware\ShoeAdmin;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\BasketController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ShoeController::class, 'index'])->name('catalog');
Route::get('/products/{id}', [ShoeController::class, 'show'])->whereNumber('id');
Route::get('/login', fn () => view('shoes.auth', ['register' => false]))->name('login');
Route::get('/register', fn () => view('shoes.auth', ['register' => true]));
Route::post('/login', [AccountController::class, 'login'])->middleware('throttle:10,1');
Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:10,1');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AccountController::class, 'logout']);
    Route::get('/cart', [BasketController::class, 'index']);
    Route::post('/cart', [BasketController::class, 'add']);
    Route::patch('/cart/{id}', [BasketController::class, 'update'])->whereNumber('id');
    Route::delete('/cart/{id}', [BasketController::class, 'remove'])->whereNumber('id');
    Route::delete('/cart', [BasketController::class, 'clear']);
    Route::post('/orders', [BasketController::class, 'checkout']);
    Route::get('/orders', [BasketController::class, 'orders']);
});

// Никакой регистрации псевдонима в Kernel не требуется.
Route::middleware(['auth', ShoeAdmin::class])->prefix('admin/products')
    ->name('admin.shoes.')->group(function () {
        Route::get('/', [AdminShoeController::class, 'index'])->name('index');
        Route::get('/create', [AdminShoeController::class, 'create'])->name('create');
        Route::post('/', [AdminShoeController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [AdminShoeController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [AdminShoeController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [AdminShoeController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });
