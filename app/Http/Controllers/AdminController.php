<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Contact;

class AdminController extends Controller
{
    public function index()
    {
        $categories = Category::all();
        $contacts = Contact::with(['category', 'tags'])->paginate(7);

        return view('admin.index', compact('categories', 'contacts'));
    }
}
