<?php

use App\Http\Controllers\Api\V1\ContactController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('contacts/export', [ContactController::class, 'export']);
    Route::apiResource('contacts', ContactController::class);
});
