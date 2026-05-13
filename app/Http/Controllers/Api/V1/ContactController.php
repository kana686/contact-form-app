<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ExportContactRequest;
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
    public function __construct(protected ContactService $contactService) {}

    public function index(IndexContactRequest $request): AnonymousResourceCollection
    {
        $data = $this->contactService->getAdminIndexData($request, $request->input('per_page', 20));

        return ContactResource::collection($data['contacts']);
    }

    public function store(StoreContactRequest $request): JsonResponse
    {
        $contact = $this->contactService->storeContact($request->validated())
            ->load(['category', 'tags']);

        return (new ContactResource($contact))
            ->additional(['status' => 201])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Contact $contact): ContactResource
    {
        return new ContactResource($contact->load(['category', 'tags']));
    }

    public function update(UpdateContactRequest $request, Contact $contact): ContactResource
    {
        $this->contactService->updateContact($contact, $request->validated());

        return new ContactResource($contact->load(['category', 'tags']));
    }

    public function destroy(Contact $contact): JsonResponse
    {
        return response()->json($contact->delete(), 204);
    }

    public function export(ExportContactRequest $request)
    {
        $callback = $this->contactService->getCsvExportCallback(
            Contact::with(['category', 'tags'])->search($request)->latest()->get()
        );

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="contacts_'.now()->format('YmdHis').'.csv"',
        ]);
    }
}
