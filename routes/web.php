<?php

use App\Http\Controllers\ContactController;
use App\Models\Category;
use App\Models\Contact;
use Illuminate\Support\Facades\Route;

Route::get('/', [ContactController::class, 'index'])->name('contact.index');
Route::post('/contacts/confirm', [ContactController::class, 'confirm'])->name('contact.confirm');
Route::post('/contacts', [ContactController::class, 'store'])->name('contact.store');
Route::get('/thanks', [ContactController::class, 'thanks'])->name('contact.thanks');

Route::get('/admin', function () { // AdminController未作成のため作成後修正
    $categories = Category::all();
    $contacts = Contact::with('category')->paginate(7);

    return view('admin.index', compact('categories', 'contacts'));
})->middleware(['auth']);
