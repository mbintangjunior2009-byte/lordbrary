<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_users_with_valid_data()
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/users', [
            'name' => 'Petugas Baru',
            'email' => 'baru@example.com',
            'role' => 'petugas',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('users.index', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'baru@example.com',
            'role' => 'petugas',
        ]);
    }

    public function test_user_creation_requires_valid_role()
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/users', [
            'name' => 'Bad Role',
            'email' => 'badrole@example.com',
            'role' => 'superadmin',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'badrole@example.com']);
    }

    public function test_admin_can_update_another_user_role()
    {
        $admin = User::factory()->admin()->create();
        $petugas = User::factory()->petugas()->create();

        $this->actingAs($admin)->patch("/users/{$petugas->id}", [
            'name' => $petugas->name,
            'email' => $petugas->email,
            'role' => 'admin',
        ])->assertRedirect(route('users.index', absolute: false));

        $this->assertDatabaseHas('users', [
            'id' => $petugas->id,
            'role' => 'admin',
        ]);
    }

    public function test_admin_cannot_change_their_own_role()
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch("/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'petugas',
        ])->assertSessionHasErrors('role');

        $this->assertTrue($admin->refresh()->isAdmin());
    }

    public function test_admin_cannot_demote_themselves_and_lose_the_last_admin()
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch("/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'petugas',
        ])->assertSessionHasErrors('role');

        $this->assertTrue($admin->refresh()->isAdmin());
    }

    public function test_admin_cannot_delete_themselves()
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->delete("/users/{$admin->id}")
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_can_delete_another_user()
    {
        $admin = User::factory()->admin()->create();
        $petugas = User::factory()->petugas()->create();

        $this->actingAs($admin)->delete("/users/{$petugas->id}")
            ->assertRedirect(route('users.index', absolute: false));

        $this->assertDatabaseMissing('users', ['id' => $petugas->id]);
    }

    public function test_users_index_searches_by_name_or_email()
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Utama']);
        User::factory()->count(15)->create();

        $response = $this->actingAs($admin)->get('/users?search=Admin+Utama');

        $response->assertOk()->assertInertia(
            fn ($page) => $page
                ->component('users/Index')
                ->where('users.total', 1)
                ->where('users.data.0.name', 'Admin Utama')
        );
    }
}
