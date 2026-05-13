<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExportContactRequest;
use App\Http\Requests\StoreContactRequest;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Services\ContactService;

class ContactController extends Controller
{
    protected $contactService;

    public function __construct(ContactService $contactService)
    {
        $this->contactService = $contactService;
    }

    public function index()
    {
        $categories = Category::all();
        $tags = Tag::all();

        return view('contact.index', compact('categories', 'tags'));
    }

    public function confirm(StoreContactRequest $request)
    {
        $validated = $request->validated();
        $confirmData = $this->contactService->getConfirmData($validated);

        return view('contact.confirm', array_merge(['validated' => $validated], $confirmData));
    }

    public function store(StoreContactRequest $request)
    {
        $validated = $request->validated();
        $this->contactService->storeContact($validated);

        return redirect()->route('contact.thanks');
    }

    public function thanks()
    {
        return view('contact.thanks');
    }

    public function export(ExportContactRequest $request)
    {
        $contacts = Contact::with('category')->search($request)->latest()->get();

        $callback = $this->contactService->getCsvExportCallback($contacts);

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="contacts_'.now()->format('YmdHis').'.csv"',
        ]);
    }
}
