<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/finance'));
require __DIR__.'/finance.php';

// Карта включает только формы. Удалённые калькуляторы исчезают автоматически.
Route::get('/sitemap.xml', function () {
    $ids = Illuminate\Support\Facades\DB::table('calculators')->orderBy('id')->pluck('id');
    return response()->view('finance.sitemap',compact('ids'))
        ->header('Content-Type','application/xml; charset=UTF-8');
});
