<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;

class ContactService
{
    public function storeContact(array $data)
    {
        return DB::transaction(function () use ($data) {
            $contact = Contact::create($data);

            if (isset($data['tag_ids'])) {
                $contact->tags()->attach($data['tag_ids']);
            }

            return $contact;
        });
    }

    public function getConfirmData(array $validatedData)
    {
        return [
            'category' => Category::find($validatedData['category_id'] ?? null),
            'tags' => Tag::whereIn('id', $validatedData['tag_ids'] ?? [])->get(),
        ];
    }
}
