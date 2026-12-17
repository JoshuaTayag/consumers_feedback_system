<?php

namespace Tests\Feature\UserManagement;

use App\Models\User;
use Tests\DatabaseTestCase;

class RegistrationDisabledTest extends DatabaseTestCase
{
    public function test_the_public_sign_up_page_is_gone(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_nobody_can_sign_up(): void
    {
        $this->post('/register', [
            'name' => 'Stranger',
            'email' => 'stranger@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertNotFound();

        $this->assertFalse(User::where('email', 'stranger@example.com')->exists());
    }

    public function test_the_login_page_has_no_sign_up_link(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('/register', false)
            ->assertSee('Ask an administrator');
    }
}
