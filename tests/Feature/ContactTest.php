<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    // --- 単体テスト (モデル・バリデーション関連) ---

    // 1つのカテゴリから、紐づく複数のお問い合わせが正しく取得できること
    public function test_category_has_many_contacts(): void
    {
        $category = Category::first();

        $this->assertGreaterThan(0, $category->contacts->count());
    }

    // 1つのお問い合わせが特定のカテゴリに属し、複数のタグと同期できること
    public function test_contact_belongs_to_category_and_syncs_tags(): void
    {
        $category = Category::first();
        $contact = Contact::factory()->create(['category_id' => $category->id]);
        $tags = Tag::take(2)->get();

        $contact->tags()->sync($tags->pluck('id'));

        $this->assertEquals($category->id, $contact->category->id);
        $this->assertCount(2, $contact->tags);
    }

    // --- 機能テスト (画面アクセス・お問い合わせ関連) ---

    // お問い合わせフォーム入力ページが正常に表示されること
    public function test_contact_form_page_displays_correctly(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewHasAll(['categories', 'tags']);
        $response->assertSee('商品のお届けについて');
    }

    // 認証されたユーザーのみが管理ダッシュボードを表示できること
    public function test_admin_access_control(): void
    {
        // 未認証の場合
        $this->get('/admin')->assertRedirect('/login');

        // 認証済みの場合
        $user = User::first() ?? User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($user)->get('/admin')->assertStatus(200);
    }

    // お問い合わせ送信後にDB保存され、サンクスページへリダイレクトされること
    public function test_contact_submission_flow(): void
    {
        $category = Category::first();
        $tag = Tag::first();

        $data = [
            'first_name' => 'テスト', // 苗字
            'last_name' => '太郎',   // 名前
            'gender' => 1,
            'email' => 'testb@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区',
            'category_id' => $category->id,
            'detail' => 'テスト内容',
            'tag_ids' => [$tag->id],
        ];

        $response = $this->post('/contacts', $data);

        $response->assertRedirect('/thanks');
        $this->assertDatabaseHas('contacts', ['email' => 'testb@example.com']);
        $this->assertDatabaseHas('contact_tag', ['tag_id' => $tag->id]);
    }
}
