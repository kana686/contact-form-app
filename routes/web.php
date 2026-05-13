<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ContactController::class, 'index'])->name('contact.index');
Route::get('/thanks', [ContactController::class, 'thanks'])->name('contact.thanks');

Route::prefix('contacts')->name('contact.')->group(function () {
    Route::post('/confirm', [ContactController::class, 'confirm'])->name('contact.confirm');
    Route::post('/', [ContactController::class, 'store'])->name('contact.store');

    Route::get('/export', [ContactController::class, 'export'])->name('export')->middleware('auth');
});

Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');

    Route::prefix('contacts')->group(function () {
        Route::get('/{contact}', [AdminController::class, 'show'])->name('show');
        Route::delete('/{contact}', [AdminController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('tags')->name('tags.')->group(function () {
        Route::post('/', [TagController::class, 'store'])->name('store');
        Route::get('/{tag}/edit', [TagController::class, 'edit'])->name('edit');
        Route::put('/{tag}', [TagController::class, 'update'])->name('update');
        Route::delete('/{tag}', [TagController::class, 'destroy'])->name('destroy');
    });
});
