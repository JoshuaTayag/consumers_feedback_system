<?php

namespace Tests\Feature\UserManagement;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\DatabaseTestCase;

class ChangePasswordTest extends DatabaseTestCase
{
    private User $currentUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->currentUser = User::factory()->create(['password' => 'current123']);
        $this->actingAs($this->currentUser);
    }

    public function test_the_page_opens(): void
    {
        $this->get(route('changePasswordForm'))->assertOk()->assertSee('Current Password');
    }

    public function test_the_password_is_changed(): void
    {
        $this->put(route('changePassword'), [
            'current_password' => 'current123',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertRedirect(route('home'));

        $this->assertTrue(Hash::check('newsecret123', $this->currentUser->fresh()->password));
    }

    public function test_a_wrong_current_password_is_rejected(): void
    {
        $this->put(route('changePassword'), [
            'current_password' => 'wrong',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('current123', $this->currentUser->fresh()->password));
    }

    public function test_the_new_password_must_be_long_confirmed_and_different(): void
    {
        $this->put(route('changePassword'), [
            'current_password' => 'current123',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->put(route('changePassword'), [
            'current_password' => 'current123',
            'password' => 'newsecret123',
            'password_confirmation' => 'other12345',
        ])->assertSessionHasErrors('password');

        $this->put(route('changePassword'), [
            'current_password' => 'current123',
            'password' => 'current123',
            'password_confirmation' => 'current123',
        ])->assertSessionHasErrors('password');
    }
}
