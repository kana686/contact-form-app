<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RedirectIfAuthenticatedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    // 認証済みユーザーがログイン画面にアクセスすると /admin にリダイレクトされること
    public function test_authenticated_users_are_redirected_from_login_page(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect('/admin');
    }

    // 認証済みユーザーが新規登録画面にアクセスすると /admin にリダイレクトされること
    public function test_authenticated_users_are_redirected_from_register_page(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get('/register');

        $response->assertRedirect('/admin');
    }

    // 認証済みユーザーがパスワード再設定依頼画面にアクセスすると /admin にリダイレクトされること
    public function test_authenticated_users_are_redirected_from_forgot_password_page(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get('/forgot-password');

        $response->assertRedirect('/admin');
    }

    // 未認証のゲストはログイン画面・新規登録画面にアクセスでき、ミドルウェアがリダイレクトしないこと
    public function test_guest_can_access_login_and_register_pages(): void
    {
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);
    }
}
