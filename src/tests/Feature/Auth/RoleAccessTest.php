<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_admin_pages()
    {
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_petugas_cannot_access_admin_user_management()
    {
        $petugas = User::factory()->petugas()->create();

        // Access is still denied server-side, but the user is redirected to
        // the dashboard with a clear error message instead of a raw 403 page.
        $this->actingAs($petugas)->get('/users')->assertRedirect(route('dashboard', absolute: false))->assertSessionHas('error');
        $this->actingAs($petugas)->get('/users/create')->assertRedirect(route('dashboard', absolute: false));
        $this->actingAs($petugas)->post('/users', [])->assertRedirect(route('dashboard', absolute: false));

        $target = User::factory()->create();

        $this->actingAs($petugas)->patch("/users/{$target->id}", [])->assertRedirect(route('dashboard', absolute: false));
        $this->actingAs($petugas)->delete("/users/{$target->id}")->assertRedirect(route('dashboard', absolute: false));

        // Nothing was actually mutated.
        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }

    public function test_admin_can_access_user_management()
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/users');

        $response->assertOk()->assertInertia(fn ($page) => $page->component('users/Index'));
    }

    public function test_petugas_and_admin_can_access_the_dashboard()
    {
        $petugas = User::factory()->petugas()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($petugas)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/dashboard')->assertOk();
    }

    public function test_public_registration_can_escalate_to_admin()
    {
        $response = $this->post('/register', [
            'name' => 'Intruder',
            'email' => 'intruder@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'intruder@example.com',
            'role' => 'petugas',
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'intruder@example.com',
            'role' => 'admin',
        ]);
    }

    public function test_seeder_accounts_have_expected_roles()
    {
        $this->seed();

        $admin = User::where('email', 'admin@perpus.test')->first();
        $petugas = User::where('email', 'petugas@perpus.test')->first();

        $this->assertNotNull($admin);
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('password', $admin->password));

        $this->assertNotNull($petugas);
        $this->assertTrue($petugas->isPetugas());
    }
}
