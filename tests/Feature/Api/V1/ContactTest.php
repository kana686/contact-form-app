<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_contacts_flow(): void
    {
        $this->seed(CategorySeeder::class);
        $category = Category::first();

        $contact = Contact::create([
            'category_id' => $category->id,
            'first_name' => 'テスト',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '住所',
            'detail' => '詳細',
        ]);

        $category = Category::first();
        $contact = Contact::factory()->create(['category_id' => $category->id]);

        $this->getJson('/api/v1/contacts')->assertStatus(200);

        $this->getJson("/api/v1/contacts/{$contact->id}")->assertStatus(200);

        $response = $this->postJson('/api/v1/contacts', [
            'first_name' => 'APIテスト',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'api@example.com',
            'tel' => '09012345678',
            'address' => '住所',
            'category_id' => $category->id,
            'detail' => '内容',
        ]);
        $response->assertStatus(201);

        $this->putJson("/api/v1/contacts/{$contact->id}", [
            'first_name' => '更新済み',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '住所',
            'category_id' => $category->id,
            'detail' => '詳細',
        ])->assertStatus(200);

        $this->deleteJson("/api/v1/contacts/{$contact->id}")->assertStatus(204);
    }
}
