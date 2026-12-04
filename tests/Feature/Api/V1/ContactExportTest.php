<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    // 正常系：フィルタ未指定時、全件が新着順(latest)でCSV出力されること
    public function test_export_returns_all_contacts_ordered_by_latest(): void
    {
        $category = Category::first();

        $old = Contact::factory()->create([
            'category_id' => $category->id,
            'first_name' => '古い',
            'last_name' => '太郎',
            'email' => 'old@example.com',
            'created_at' => now()->subDays(2),
        ]);

        $new = Contact::factory()->create([
            'category_id' => $category->id,
            'first_name' => '新しい',
            'last_name' => '次郎',
            'email' => 'new@example.com',
            'created_at' => now(),
        ]);

        $response = $this->get('/api/v1/contacts/export');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename="contacts_', $response->headers->get('Content-Disposition'));

        $csv = $response->streamedContent();

        $this->assertStringContainsString('ID,氏名,性別,メールアドレス,電話番号,住所,建物名,お問い合わせ項目,お問い合わせ内容,作成日時', $csv);
        $this->assertStringContainsString('new@example.com', $csv);
        $this->assertStringContainsString('old@example.com', $csv);

        // 新着順（$new が $old より前に出力される）であること
        $this->assertTrue(
            strpos($csv, 'new@example.com') < strpos($csv, 'old@example.com')
        );
    }

    // 正常系：keyword による絞り込みが機能すること
    public function test_export_filters_by_keyword(): void
    {
        $category = Category::first();

        Contact::factory()->create([
            'category_id' => $category->id,
            'first_name' => 'キーワード対象',
            'email' => 'match@example.com',
        ]);
        Contact::factory()->create([
            'category_id' => $category->id,
            'first_name' => '対象外',
            'email' => 'nomatch@example.com',
        ]);

        $response = $this->get('/api/v1/contacts/export?keyword='.rawurlencode('キーワード対象'));

        $response->assertStatus(200);
        $csv = $response->streamedContent();

        $this->assertStringContainsString('match@example.com', $csv);
        $this->assertStringNotContainsString('nomatch@example.com', $csv);
    }

    // 正常系：gender による絞り込みが機能すること
    public function test_export_filters_by_gender(): void
    {
        $category = Category::first();

        Contact::factory()->create([
            'category_id' => $category->id,
            'gender' => 1,
            'email' => 'male@example.com',
        ]);
        Contact::factory()->create([
            'category_id' => $category->id,
            'gender' => 2,
            'email' => 'female@example.com',
        ]);

        $response = $this->get('/api/v1/contacts/export?gender=1');

        $response->assertStatus(200);
        $csv = $response->streamedContent();

        $this->assertStringContainsString('male@example.com', $csv);
        $this->assertStringNotContainsString('female@example.com', $csv);
    }

    // 正常系：category_id による絞り込みが機能すること
    public function test_export_filters_by_category_id(): void
    {
        $categories = Category::take(2)->get();

        Contact::factory()->create([
            'category_id' => $categories[0]->id,
            'email' => 'cat1@example.com',
        ]);
        Contact::factory()->create([
            'category_id' => $categories[1]->id,
            'email' => 'cat2@example.com',
        ]);

        $response = $this->get("/api/v1/contacts/export?category_id={$categories[0]->id}");

        $response->assertStatus(200);
        $csv = $response->streamedContent();

        $this->assertStringContainsString('cat1@example.com', $csv);
        $this->assertStringNotContainsString('cat2@example.com', $csv);
    }

    // 正常系：date による絞り込みが機能すること
    public function test_export_filters_by_date(): void
    {
        $category = Category::first();

        Contact::factory()->create([
            'category_id' => $category->id,
            'email' => 'today@example.com',
            'created_at' => now(),
        ]);
        Contact::factory()->create([
            'category_id' => $category->id,
            'email' => 'yesterday@example.com',
            'created_at' => now()->subDay(),
        ]);

        $response = $this->get('/api/v1/contacts/export?date='.now()->format('Y-m-d'));

        $response->assertStatus(200);
        $csv = $response->streamedContent();

        $this->assertStringContainsString('today@example.com', $csv);
        $this->assertStringNotContainsString('yesterday@example.com', $csv);
    }

    // 正常系：authorize() が常に true のため、未認証でもアクセスできること
    public function test_export_is_accessible_without_authentication(): void
    {
        $response = $this->get('/api/v1/contacts/export');

        $response->assertStatus(200);
    }

    // 異常系：gender が許可された値（1,2,3）以外の場合バリデーションエラーになること
    public function test_export_validation_fails_with_invalid_gender(): void
    {
        $response = $this->getJson('/api/v1/contacts/export?gender=9');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['gender']);
    }

    // 異常系：category_id が存在しないIDの場合バリデーションエラーになること
    public function test_export_validation_fails_with_nonexistent_category_id(): void
    {
        $response = $this->getJson('/api/v1/contacts/export?category_id=999999');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['category_id']);
    }

    // 異常系：date が不正な日付形式の場合バリデーションエラーになること
    public function test_export_validation_fails_with_invalid_date(): void
    {
        $response = $this->getJson('/api/v1/contacts/export?date=invalid-date');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['date']);
    }

    // 異常系：keyword が255文字を超える場合バリデーションエラーになること
    public function test_export_validation_fails_with_too_long_keyword(): void
    {
        $response = $this->getJson('/api/v1/contacts/export?keyword='.str_repeat('あ', 256));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['keyword']);
    }
}
