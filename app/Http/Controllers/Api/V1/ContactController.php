<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexContactRequest;
use App\Http\Requests\Api\V1\StoreContactRequest;
use App\Http\Requests\Api\V1\UpdateContactRequest;
use App\Http\Resources\Api\V1\ContactResource;
use App\Models\Contact;
use App\Services\ContactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ContactController extends Controller
{
    protected $contactService;

    public function __construct(ContactService $contactService)
    {
        $this->contactService = $contactService;
    }

    public function index(IndexContactRequest $request): AnonymousResourceCollection
    {
        $data = $this->contactService->getAdminIndexData($request, $request->input('per_page', 20));

        return ContactResource::collection($data['contacts']);
    }

    public function store(StoreContactRequest $request): JsonResponse
    {
        $contact = $this->contactService->storeContact($request->validated());

        $contact->load(['category', 'tags']);

        return (new ContactResource($contact))
            ->additional(['status' => 201])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Contact $contact): ContactResource
    {
        $contact->load(['category', 'tags']);

        return new ContactResource($contact);
    }

    public function update(UpdateContactRequest $request, Contact $contact): ContactResource
    {
        $validated = $request->validated();

        $contact->update($validated);

        if (isset($validated['tag_ids'])) {
            $contact->tags()->sync($validated['tag_ids']);
        }

        $contact->load(['category', 'tags']);

        return new ContactResource($contact);
    }

    public function destroy(Contact $contact): JsonResponse
    {
        $contact->delete();

        return response()->json(null, 204);
    }

    public function export(ExportContactRequest $request)
    {
        $contacts = Contact::with(['category', 'tags'])->search($request)->latest()->get();

        $callback = $this->contactService->getCsvExportCallback($contacts);

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="contacts_'.now()->format('YmdHis').'.csv"',
        ]);
    }

    private function transformGender($gender)
    {
        return match ((int) $gender) {
            1 => '男性',
            2 => '女性',
            3 => 'その他',
            default => '',
        };
    }
}
