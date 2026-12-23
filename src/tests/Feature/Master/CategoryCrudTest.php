<?php

namespace Tests\Feature\Master;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_category_pages()
    {
        $this->get('/categories')->assertRedirect('/login');
    }

    public function test_petugas_cannot_manage_categories()
    {
        $petugas = User::factory()->petugas()->create();

        $this->actingAs($petugas)->get('/categories')->assertRedirect(route('dashboard', absolute: false))->assertSessionHas('error');
        $this->actingAs($petugas)->post('/categories', ['name' => 'Hack'])->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseMissing('categories', ['name' => 'Hack']);
    }

    public function test_admin_can_view_create_and_update_categories()
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/categories')->assertOk()->assertInertia(fn ($page) => $page->component('categories/Index'));

        $this->actingAs($admin)->post('/categories', ['name' => 'Teknologi'])
            ->assertRedirect(route('categories.index', absolute: false));
        $this->assertDatabaseHas('categories', ['name' => 'Teknologi']);

        $category = Category::where('name', 'Teknologi')->first();

        $this->actingAs($admin)->patch("/categories/{$category->id}", ['name' => 'Teknologi Baru'])
            ->assertRedirect(route('categories.index', absolute: false));
        $this->assertDatabaseHas('categories', ['name' => 'Teknologi Baru']);
    }

    public function test_category_validation_rejects_blank_and_duplicate_names()
    {
        $admin = User::factory()->admin()->create();
        Category::create(['name' => 'Filsafat']);

        $this->actingAs($admin)->post('/categories', ['name' => ''])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post('/categories', ['name' => 'Filsafat'])->assertSessionHasErrors('name');
    }

    public function test_admin_can_delete_an_unused_category()
    {
        $admin = User::factory()->admin()->create();
        $category = Category::create(['name' => 'Sementara']);

        $this->actingAs($admin)->delete("/categories/{$category->id}")
            ->assertRedirect(route('categories.index', absolute: false));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_in_use_cannot_be_deleted()
    {
        $admin = User::factory()->admin()->create();
        $category = Category::create(['name' => 'Dipakai']);
        Book::factory()->create(['category_id' => $category->id]);

        $this->actingAs($admin)->delete("/categories/{$category->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_category_search_and_pagination()
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Biasa']);
        Category::create(['name' => 'Zebra Unik']);
        Category::factory()->count(12)->create();

        $response = $this->actingAs($admin)->get('/categories?search=Zebra');

        $response->assertOk()->assertInertia(
            fn ($page) => $page
                ->component('categories/Index')
                ->where('categories.total', 1)
                ->where('categories.data.0.name', 'Zebra Unik')
        );

        $this->actingAs($admin)->get('/categories')->assertOk()->assertInertia(
            fn ($page) => $page->where('categories.total', 13)->where('categories.per_page', 10)
        );
    }
}
