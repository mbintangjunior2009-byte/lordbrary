<?php

namespace Tests\Feature\Master;

use App\Models\Book;
use App\Models\Category;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederVolumeTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_at_least_five_rows_per_table()
    {
        $this->seed();

        $this->assertGreaterThanOrEqual(5, User::count());
        $this->assertGreaterThanOrEqual(5, Category::count());
        $this->assertGreaterThanOrEqual(5, Book::count());
        $this->assertGreaterThanOrEqual(5, Member::count());
    }

    public function test_seeded_books_reference_existing_categories()
    {
        $this->seed();

        $categoryIds = Category::pluck('id');

        Book::all()->each(function (Book $book) use ($categoryIds) {
            $this->assertContains($book->category_id, $categoryIds->all());
            $this->assertGreaterThanOrEqual(0, $book->stock);
        });
    }
}
