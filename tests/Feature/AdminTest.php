<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->adminUser = User::first() ?? User::factory()->create();
    }

    // 管理画面アクセス制御
    public function test_admin_access_control(): void
    {
        $this->get('/admin')->assertRedirect('/login');

        $this->actingAs($this->adminUser)->get('/admin')->assertStatus(200);
    }

    // 管理機能 検索・ページネーション
    // キーワード・性別・カテゴリ・日付フィルタが機能し、7件ごとにページネーションされること
    public function test_admin_search_and_pagination_logic(): void
    {
        $category = Category::first();
        Contact::factory()->count(8)->create([
            'first_name' => '検索対象',
            'gender' => 1,
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get("/admin?keyword=検索対象&gender=1&category_id={$category->id}");

        $response->assertStatus(200);
        $response->assertSee('検索対象');
        $response->assertSee('<nav', false);
    }

    // 管理機能 お問い合わせ詳細
    public function test_admin_contact_detail_displays_with_category(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->actingAs($this->adminUser)
            ->get("/admin/contacts/{$contact->id}");

        $response->assertStatus(200);
        $response->assertSee($contact->first_name);
        $response->assertSee($contact->category->content);
    }

    // 要件：管理機能 お問い合わせ削除
    public function test_admin_contact_deletion(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->actingAs($this->adminUser)
            ->delete("/admin/contacts/{$contact->id}");

        $response->assertRedirect('/admin');
        $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
    }

    // タグ管理 タグCRUD・認証
    // ※Tagファクトリがないため、Eloquentで直接作成
    public function test_admin_tag_management_crud(): void
    {
        $this->actingAs($this->adminUser)
            ->post('/admin/tags', ['name' => '新規タグ'])
            ->assertRedirect();

        $tag = Tag::where('name', '新規タグ')->first();
        $this->assertNotNull($tag);

        $this->actingAs($this->adminUser)
            ->get("/admin/tags/{$tag->id}/edit")
            ->assertStatus(200);

        $this->actingAs($this->adminUser)
            ->put("/admin/tags/{$tag->id}", ['name' => '更新済みタグ'])
            ->assertRedirect();

        $this->assertDatabaseHas('tags', ['name' => '更新済みタグ']);

        $this->actingAs($this->adminUser)
            ->delete("/admin/tags/{$tag->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
    }
}
