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

    public function getCsvExportCallback($contacts)
    {
        return function () use ($contacts) {
            $file = fopen('php://output', 'w');

            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, ['ID', '氏名', '性別', 'メールアドレス', '電話番号', '住所', '建物名', 'お問い合わせ項目', 'お問い合わせ内容', '作成日時']);

            foreach ($contacts as $contact) {
                fputcsv($file, $contact->toCsvRow());
            }

            fclose($file);
        };
    }

    public function getAdminIndexData($request, int $perPage = 7)
    {
        return [
            'categories' => Category::all(),
            'tags' => Tag::all(),
            'contacts' => Contact::with(['category', 'tags'])
                ->search($request)
                ->paginate($perPage),
        ];
    }

    public function getFormData()
    {
        return [
            'categories' => Category::all(),
            'tags' => Tag::all(),
        ];
    }

    public function updateContact(Contact $contact, array $data): Contact
    {
        $contact->update($data);

        if (isset($data['tag_ids'])) {
            $contact->tags()->sync($data['tag_ids']);
        }

        return $contact;
    }
}
