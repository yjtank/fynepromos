<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_edit_users(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertSee($admin->email);

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Novo usuário',
            'email' => 'novo@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'is_admin' => '1',
        ])->assertRedirect(route('users.index'));

        $user = User::where('email', 'novo@example.com')->sole();
        $this->assertTrue($user->is_admin);
        $this->assertNotNull($user->email_verified_at);

        $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => 'Usuário editado',
            'email' => 'editado@example.com',
            'is_admin' => '1',
        ])->assertRedirect(route('users.index'));

        $this->assertSame('Usuário editado', $user->fresh()->name);
        $this->assertSame('editado@example.com', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_admin_cannot_remove_its_own_admin_access(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
        ])->assertSessionHasErrors('is_admin');

        $this->assertTrue($admin->fresh()->is_admin);
    }
}
