<?php

use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\LocaleController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::put('locale', [LocaleController::class, 'update'])->name('locale.update');
});
