<?php

namespace Tests\Feature\Master;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCrudTest extends TestCase
{
    use RefreshDatabase;

    private function validBookPayload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'BK-TEST1',
            'title' => 'Buku Uji',
            'author' => 'Penulis Uji',
            'publisher' => 'Penerbit Uji',
            'year' => 2024,
            'stock' => 3,
            'category_id' => Category::firstOrCreate(['name' => 'Umum'])->id,
        ], $overrides);
    }

    public function test_petugas_cannot_manage_books()
    {
        $petugas = User::factory()->petugas()->create();

        $this->actingAs($petugas)->get('/books')->assertRedirect(route('dashboard', absolute: false))->assertSessionHas('error');
        $this->actingAs($petugas)->post('/books', $this->validBookPayload())->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseMissing('books', ['code' => 'BK-TEST1']);
    }

    public function test_admin_can_create_and_update_books()
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/books', $this->validBookPayload())
            ->assertRedirect(route('books.index', absolute: false));
        $book = Book::where('code', 'BK-TEST1')->first();
        $this->assertSame(3, $book->stock);

        $this->actingAs($admin)->patch("/books/{$book->id}", $this->validBookPayload(['title' => 'Judul Baru', 'stock' => 7]))
            ->assertRedirect(route('books.index', absolute: false));
        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => 'Judul Baru', 'stock' => 7]);
    }

    public function test_book_validation_rejects_invalid_payloads()
    {
        $admin = User::factory()->admin()->create();
        $payload = $this->validBookPayload();

        $this->actingAs($admin)->post('/books', ['title' => 'Tanpa field lain'])->assertSessionHasErrors(['code', 'author', 'stock', 'category_id']);
        $this->actingAs($admin)->post('/books', array_merge($payload, ['stock' => -1]))->assertSessionHasErrors('stock');
        $this->actingAs($admin)->post('/books', array_merge($payload, ['category_id' => 999999]))->assertSessionHasErrors('category_id');
        $this->actingAs($admin)->post('/books', $payload)->assertRedirect();
        $this->actingAs($admin)->post('/books', $payload)->assertSessionHasErrors('code');
    }

    public function test_admin_can_delete_an_unused_book()
    {
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create();

        $this->actingAs($admin)->delete("/books/{$book->id}")
            ->assertRedirect(route('books.index', absolute: false));
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_book_with_loan_history_cannot_be_deleted()
    {
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create();
        $member = Member::factory()->create();

        Loan::create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'borrowed_at' => now()->toDateString(),
            'due_at' => now()->addDays(7)->toDateString(),
            'status' => Loan::STATUS_BORROWED,
            'fine_amount' => 0,
        ]);

        $this->actingAs($admin)->delete("/books/{$book->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    public function test_book_search_and_pagination()
    {
        $admin = User::factory()->admin()->create();
        Book::factory()->create(['code' => 'BK-ZEBRA', 'title' => 'Zebra Langka', 'author' => 'Penulis Z']);
        Book::factory()->count(12)->create();

        $this->actingAs($admin)->get('/books?search=Zebra')->assertOk()->assertInertia(
            fn ($page) => $page
                ->component('books/Index')
                ->where('books.total', 1)
                ->where('books.data.0.code', 'BK-ZEBRA')
        );

        $this->actingAs($admin)->get('/books')->assertOk()->assertInertia(
            fn ($page) => $page->where('books.per_page', 10)
        );
    }
}
