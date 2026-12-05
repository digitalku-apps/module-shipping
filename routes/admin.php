<?php

use Illuminate\Support\Facades\Route;

Route::view('tarif', 'shipping::admin.rates')->middleware('can:shipping.rates.view')->name('rates');
