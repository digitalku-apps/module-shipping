<?php

use Digitalku\Modules\Shipping\Http\RegionController;
use Illuminate\Support\Facades\Route;

Route::get('wilayah', RegionController::class)->middleware('throttle:120,1')->name('regions');
