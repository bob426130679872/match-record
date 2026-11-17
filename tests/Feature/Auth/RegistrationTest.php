<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'username' => 'Test_User',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        // 代稱一律存小寫
        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'username' => 'test_user']);
    }

    public function test_username_must_be_valid_and_not_reserved()
    {
        foreach (['ab', 'has space', '中文名字', 'dashboard', 'Admin'] as $username) {
            $this->post(route('register.store'), [
                'username' => $username,
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])->assertSessionHasErrors('username');
        }

        $this->assertGuest();
    }
}
