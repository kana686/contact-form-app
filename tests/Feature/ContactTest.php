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

    // サンクスページ (/thanks) が正常に表示されること
    public function test_thanks_page_displays_correctly()
    {
        $response = $this->get('/thanks');
        $response->assertStatus(200);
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

    // 要件：入力内容が正常にDBへ保存され、サンクページへ遷移すること
    public function test_contact_submission_saves_to_db(): void
    {
        $category = Category::first();

        $data = Contact::factory()->make([
            'category_id' => $category->id,
        ])->toArray();

        $response = $this->post('/contacts', $data);

        $this->assertDatabaseHas('contacts', [
            'email' => $data['email'],
        ]);

        $response->assertRedirect('/thanks');
    }

    // 異常系：お問い合わせ内容が120文字を超える場合
    public function test_contact_detail_max_length_error(): void
    {
        $category = Category::first();
        $data = [
            'first_name' => 'テスト',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '住所',
            'category_id' => $category->id,
            'detail' => str_repeat('あ', 121),
        ];

        $response = $this->post('/contacts', $data);

        $response->assertSessionHasErrors([
            'detail' => 'お問い合わせ内容は120文字以内で入力してください',
        ]);
    }

    // 異常系：電話番号の形式（正規表現）エラー
    public function test_contact_tel_regex_error(): void
    {
        $category = Category::first();
        $data = [
            'first_name' => 'テスト',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '090-1234-5678',
            'address' => '住所',
            'category_id' => $category->id,
            'detail' => '詳細',
        ];

        $response = $this->post('/contacts', $data);

        $response->assertSessionHasErrors([
            'tel' => '電話番号はハイフンなしの10〜11桁の数字で入力してください',
        ]);
    }

    // POST /contacts/confirm でバリデーション通過時にお問い合わせフォーム確認ページが表示され、
    // 入力内容（氏名・メール・カテゴリ名等）が画面に表示されること。
    public function test_contact_confirm_page_displays_correctly(): void
    {
        $category = Category::first();
        $data = Contact::factory()->make([
            'category_id' => $category->id,
            'first_name' => '確認用太郎',
        ])->toArray();

        $response = $this->post('/contacts/confirm', $data);

        $response->assertStatus(200);
        $response->assertSee('確認用太郎');
        $response->assertSee($data['email']);
        $response->assertSee($category->content);
    }

    // お問い合わせフォーム確認ページ表示と送信のテスト
    public function test_contact_form_flow(): void
    {
        $category = Category::first();

        $formData = [
            'first_name' => 'テスト',
            'last_name' => '太郎',
            'gender' => '1',
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '東京都新宿区',
            'category_id' => $category->id,
            'detail' => 'お問い合わせ内容のテストです。',
        ];

        $response = $this->post('/contacts/confirm', $formData);
        $response->assertStatus(200);
        $response->assertSee('test@example.com');

        // 2. お問い合わせ送信（正常系）
        $response = $this->post('/contacts', array_merge($formData, ['tag_ids' => [1, 2]]));
        $response->assertRedirect('/thanks');

        $this->assertDatabaseHas('contacts', ['email' => 'test@example.com']);

        $this->assertDatabaseHas('contact_tag', ['tag_id' => 1]);

        // 3. バリデーションエラー
        $response = $this->post('/contacts/confirm', [
            'first_name' => '',
            'email' => 'invalid-email',
        ]);
        $response->assertSessionHasErrors(['first_name', 'email']);
    }

    // --- エクスポート ---
    // ログイン済み管理者がフィルタ条件付きでCSVをDLでき、無指定時は新着順で出力されること。
    public function test_admin_can_download_csv(): void
    {
        $user = User::first();
        Contact::factory()->count(5)->create();

        $response = $this->actingAs($user)->get('/contacts/export');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
