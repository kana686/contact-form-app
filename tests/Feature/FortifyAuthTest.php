<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FortifyAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    // 新規登録画面が表示されること
    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertStatus(200);
    }

    // 正しい入力で新規登録でき、自動ログイン後 /admin にリダイレクトされること
    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => '新規太郎',
            'email' => 'newuser@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect('/admin');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'newuser@example.com']);
    }

    // 名前未入力の場合、CreateNewUserの日本語バリデーションメッセージでエラーになること
    public function test_registration_fails_with_invalid_data(): void
    {
        $response = $this->post('/register', [
            'name' => '',
            'email' => 'invalid@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors(['name' => 'お名前を入力してください']);
        $this->assertGuest();
    }

    // ログイン画面が表示されること
    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertStatus(200);
    }

    // 正しい認証情報でログインでき、/admin にリダイレクトされること
    public function test_users_can_authenticate_with_correct_credentials(): void
    {
        $user = User::first();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/admin');
    }

    // パスワードが誤っている場合、ログインに失敗し未認証のままであること
    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::first();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    // ログアウト後、カスタムLogoutResponseにより /login にリダイレクトされ未認証になること
    public function test_users_can_logout(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    // /forgot-password 送信でパスワードリセット通知が送信されること
    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::first();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    // 発行されたトークンで /reset-password を送信すると、パスワードが実際に更新されること
    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::first();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

            $response->assertRedirect('/login');

            return true;
        });

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    // 認証済みユーザーがプロフィール情報（氏名・メールアドレス）を更新できること
    public function test_profile_information_can_be_updated(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->put('/user/profile-information', [
            'name' => '更新後の名前',
            'email' => 'updated@example.com',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertSame('更新後の名前', $user->fresh()->name);
        $this->assertSame('updated@example.com', $user->fresh()->email);
    }

    // 既存の別ユーザーと同じメールアドレスに更新しようとするとエラーになること
    public function test_profile_information_update_fails_with_invalid_email(): void
    {
        $user = User::first();
        $other = User::factory()->create(['email' => 'duplicate@example.com']);

        $response = $this->actingAs($user)->put('/user/profile-information', [
            'name' => $user->name,
            'email' => $other->email,
        ]);

        $response->assertSessionHasErrors('email', null, 'updateProfileInformation');
    }

    // 現在のパスワードが正しい場合にパスワードを更新できること
    public function test_password_can_be_updated(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->put('/user/password', [
            'current_password' => 'password',
            'password' => 'new-strong-password',
            'password_confirmation' => 'new-strong-password',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-strong-password', $user->fresh()->password));
    }

    // 現在のパスワードが誤っている場合、パスワード更新に失敗すること
    public function test_password_update_fails_with_invalid_current_password(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->put('/user/password', [
            'current_password' => 'wrong-current-password',
            'password' => 'new-strong-password',
            'password_confirmation' => 'new-strong-password',
        ]);

        $response->assertSessionHasErrors('current_password', null, 'updatePassword');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
