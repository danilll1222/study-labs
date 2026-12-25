<?php
use App\Http\Controllers\ShoeController;
use Illuminate\Support\Facades\Route;

// Стандартный RouteServiceProvider Laravel уже добавляет /api.
Route::get('/products', [ShoeController::class, 'api']);
