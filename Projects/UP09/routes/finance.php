<?php
use App\Http\Controllers\FinanceController as Calculator;
use App\Http\Controllers\FinanceAdminController as Admin;
use Illuminate\Support\Facades\Route;

Route::prefix('finance')->group(function () {
    Route::get('/', [Calculator::class, 'index']);
    Route::post('/calculate/{id}', [Calculator::class, 'store'])->whereNumber('id')->middleware('throttle:30,1,calc');
    Route::post('/letter', [Calculator::class, 'letter'])->middleware('throttle:10,1,letter');
    Route::post('/login', [Admin::class, 'login'])->middleware('throttle:5,1,login');
    Route::post('/logout', [Admin::class, 'logout']);
    Route::get('/admin', [Admin::class, 'index']);
    Route::get('/admin/csv', [Admin::class, 'csv']);
    Route::post('/admin/items', [Admin::class, 'save']);
    Route::put('/admin/items/{id}', [Admin::class, 'save'])->whereNumber('id')->middleware('throttle:30,1,admin');
    Route::delete('/admin/items/{id}', [Admin::class, 'remove'])->whereNumber('id')->middleware('throttle:30,1,admin');
});
