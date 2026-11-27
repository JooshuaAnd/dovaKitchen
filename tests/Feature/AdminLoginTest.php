<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get(route('login'));
        $response->assertStatus(200);
    }

    public function test_admin_can_authenticate_and_redirect_to_dashboard(): void
    {
        $admin = User::create([
            'name' => 'Admin Dova',
            'email' => 'admin@dovakitchen.com',
            'password' => bcrypt('password123'),
            'is_admin' => true,
        ]);

        $response = $this->post(route('login.post'), [
            'email' => 'admin@dovakitchen.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_user_receives_error_notification_when_credentials_are_wrong(): void
    {
        $response = $this->from(route('login'))->post(route('login.post'), [
            'email' => 'salah@example.com',
            'password' => 'password-ngawur',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan salah. Silakan periksa kembali.',
        ]);
    }

    public function test_non_admin_cannot_access_admin_dashboard(): void
    {
        User::create([
            'name' => 'Customer Biasa',
            'email' => 'customer@example.com',
            'password' => bcrypt('password123'),
            'is_admin' => false,
        ]);

        $response = $this->from(route('login'))->post(route('login.post'), [
            'email' => 'customer@example.com',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'email' => 'Akun ini tidak memiliki akses administrator.',
        ]);
    }

    public function test_user_can_logout_via_post_and_get(): void
    {
        $user = User::create([
            'name' => 'User Test',
            'email' => 'logout-test@example.com',
            'password' => bcrypt('password123'),
        ]);

        // Logout via POST
        $postResponse = $this->actingAs($user)->post(route('logout'));
        $this->assertGuest();
        $postResponse->assertRedirect(route('home'));

        // Logout via GET
        $getResponse = $this->actingAs($user)->get(route('logout'));
        $this->assertGuest();
        $getResponse->assertRedirect(route('home'));
    }
}
