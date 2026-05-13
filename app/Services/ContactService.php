<?php

namespace App\Services;

use App\Models\Contact;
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
}
