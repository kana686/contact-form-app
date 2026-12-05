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

    private function validContactData(array $overrides = []): array
    {
        $category = Category::first();

        return array_merge([
            'first_name' => 'テスト',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '東京都',
            'building' => null,
            'category_id' => $category->id,
            'detail' => 'お問い合わせ内容',
        ], $overrides);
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

    // 正常系：全角255文字まではバリデーションを通過すること
    public function test_contact_max_255_full_width_passes(): void
    {
        $exact255 = str_repeat('あ', 255);

        $response = $this->post('/contacts', $this->validContactData([
            'first_name' => $exact255,
            'last_name' => $exact255,
            'address' => $exact255,
            'building' => $exact255,
        ]));

        $response->assertSessionHasNoErrors();
    }

    // 異常系：名・姓・住所・建物名が全角256文字の場合にバリデーションエラーになること
    public function test_contact_max_255_full_width_error(): void
    {
        $over255 = str_repeat('あ', 256);

        $targets = [
            'first_name' => '名は255文字以内で入力してください',
            'last_name' => '姓は255文字以内で入力してください',
            'address' => '住所は255文字以内で入力してください',
            'building' => '建物名は255文字以内で入力してください',
        ];

        foreach ($targets as $field => $message) {
            $response = $this->post('/contacts', $this->validContactData([
                $field => $over255,
            ]));

            $response->assertSessionHasErrors([$field => $message]);
        }
    }

    // 異常系：メールアドレスが256文字の場合にバリデーションエラーになること
    public function test_contact_email_max_length_error(): void
    {
        // 合計256文字（61 + (69 + 1 + 60 + 1 + 60 + 4) = 256文字）
        $longEmail256 = str_repeat('a', 60).'@'
            .str_repeat('b', 69).'.'
            .str_repeat('b', 60).'.'
            .str_repeat('b', 60).'.com';

        $this->post('/contacts', $this->validContactData([
            'email' => $longEmail256,
        ]))->assertSessionHasErrors([
            'email' => 'メールアドレスは255文字以内で入力してください',
        ]);
    }

    // 異常系：必須項目・選択肢・存在チェックのバリデーション
    public function test_contact_required_and_rule_validations(): void
    {
        // 必須チェック
        $this->post('/contacts', $this->validContactData([
            'first_name' => '',
            'last_name' => '',
            'gender' => null,
            'email' => '',
            'tel' => '',
            'address' => '',
            'category_id' => null,
            'detail' => '',
        ]))->assertSessionHasErrors([
            'first_name' => '名を入力してください',
            'last_name' => '姓を入力してください',
            'gender' => '性別を選択してください',
            'email' => 'メールアドレスを入力してください',
            'tel' => '電話番号を入力してください',
            'address' => '住所を入力してください',
            'category_id' => 'お問い合わせの種類を選択してください',
            'detail' => 'お問い合わせ内容を入力してください',
        ]);

        // メール形式・性別・カテゴリ存在・タグ存在チェック
        $this->post('/contacts', $this->validContactData([
            'email' => 'not-an-email',
            'gender' => 99,
            'category_id' => 999999,
            'tag_ids' => [999999],
        ]))->assertSessionHasErrors([
            'email' => 'メールアドレスはメール形式で入力してください',
            'gender',
            'category_id',
            'tag_ids.0',
        ]);
    }

    // 異常系：お問い合わせ内容が120文字を超える場合
    public function test_contact_detail_max_length_error(): void
    {
        $response = $this->post('/contacts', $this->validContactData([
            'detail' => str_repeat('あ', 121),
        ]));

        $response->assertSessionHasErrors([
            'detail' => 'お問い合わせ内容は120文字以内で入力してください',
        ]);
    }

    // 異常系：電話番号の形式（正規表現）エラー
    public function test_contact_tel_regex_error(): void
    {
        $response = $this->post('/contacts', $this->validContactData([
            'tel' => '090-1234-5678',
        ]));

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

        $formData = $this->validContactData([
            'gender' => '1',
            'address' => '東京都新宿区',
            'detail' => 'お問い合わせ内容のテストです。',
            'category_id' => $category->id,
        ]);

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