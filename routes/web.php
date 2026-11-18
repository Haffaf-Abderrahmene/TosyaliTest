<?php

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/currency-rates');
Route::get('/currency-rates', [Controller::class, 'index'])->name('currency-rates');
Route::match(['get', 'post'], '/currency-rates/refresh', [Controller::class, 'refresh'])->name('currency-rates.refresh');
