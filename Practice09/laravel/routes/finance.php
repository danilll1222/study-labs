<?php
use App\Http\Controllers\FinanceController as Calculator;
use App\Http\Controllers\FinanceAdminController as Admin;
use Illuminate\Support\Facades\Route;

Route::prefix('finance')->group(function () {
    Route::get('/', [Calculator::class, 'index']);
    Route::post('/calculate/{id}', [Calculator::class, 'store'])->whereNumber('id');
    Route::post('/letter', [Calculator::class, 'letter'])->middleware('throttle:10,1');
    Route::post('/login', [Admin::class, 'login'])->middleware('throttle:5,1');
    Route::post('/logout', [Admin::class, 'logout']);
    Route::get('/admin', [Admin::class, 'index']);
    Route::get('/admin/csv', [Admin::class, 'csv']);
    Route::post('/admin/items', [Admin::class, 'save']);
    Route::put('/admin/items/{id}', [Admin::class, 'save'])->whereNumber('id');
    Route::delete('/admin/items/{id}', [Admin::class, 'remove'])->whereNumber('id');
});
