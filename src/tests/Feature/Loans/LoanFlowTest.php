<?php

namespace Tests\Feature\Loans;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LoanFlowTest extends TestCase
{
    use RefreshDatabase;

    private function petugas(): User
    {
        return User::factory()->petugas()->create();
    }

    private function activeLoanFor(Member $member, Book $book): Loan
    {
        return Loan::create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'borrowed_at' => Carbon::today(),
            'due_at' => Carbon::today()->addDays(Loan::LOAN_DAYS),
            'status' => Loan::STATUS_BORROWED,
            'fine_amount' => 0,
        ]);
    }

    public function test_guests_are_redirected_from_loan_pages()
    {
        $this->get('/loans')->assertRedirect('/login');
        $this->post('/loans', [])->assertRedirect('/login');
    }

    public function test_both_petugas_and_admin_can_access_loans()
    {
        $petugas = $this->petugas();
        $admin = User::factory()->admin()->create();

        $this->actingAs($petugas)->get('/loans')->assertOk()->assertInertia(fn ($page) => $page->component('loans/Index'));
        $this->actingAs($petugas)->get('/loans/create')->assertOk();
        $this->actingAs($admin)->get('/loans')->assertOk();
    }

    public function test_petugas_can_record_a_borrowing()
    {
        $book = Book::factory()->create(['stock' => 2]);
        $member = Member::factory()->create();

        $this->actingAs($this->petugas())->post('/loans', [
            'member_id' => $member->id,
            'book_id' => $book->id,
        ])->assertRedirect(route('loans.index', absolute: false));

        $loan = Loan::query()
            ->where('member_id', $member->id)
            ->where('book_id', $book->id)
            ->first();

        $this->assertNotNull($loan);
        $this->assertSame(Loan::STATUS_BORROWED, $loan->status);
        $this->assertTrue($loan->due_at->equalTo(Carbon::today()->addDays(Loan::LOAN_DAYS)));
        $this->assertSame(0, $loan->fine_amount);

        $this->assertSame(1, $book->fresh()->stock);
    }

    public function test_borrowing_is_rejected_when_stock_is_zero()
    {
        $book = Book::factory()->create(['stock' => 0]);
        $member = Member::factory()->create();

        $this->actingAs($this->petugas())->post('/loans', [
            'member_id' => $member->id,
            'book_id' => $book->id,
        ])->assertSessionHasErrors('book_id');

        $this->assertDatabaseMissing('loans', [
            'member_id' => $member->id,
            'book_id' => $book->id,
        ]);
        $this->assertSame(0, $book->fresh()->stock);
    }

    public function test_borrowing_is_rejected_when_member_has_three_active_loans()
    {
        $member = Member::factory()->create();
        $books = Book::factory()->count(Loan::MAX_ACTIVE_LOANS)->create(['stock' => 5]);
        $books->each(fn (Book $book) => $this->activeLoanFor($member, $book));

        $extraBook = Book::factory()->create(['stock' => 1]);

        $this->actingAs($this->petugas())->post('/loans', [
            'member_id' => $member->id,
            'book_id' => $extraBook->id,
        ])->assertSessionHasErrors('member_id');

        $this->assertSame(Loan::MAX_ACTIVE_LOANS, $member->loans()->where('status', Loan::STATUS_BORROWED)->count());
        $this->assertSame(1, $extraBook->fresh()->stock);
    }

    public function test_last_copy_cannot_be_oversold_by_a_second_request()
    {
        $book = Book::factory()->create(['stock' => 1]);
        $first = Member::factory()->create();
        $second = Member::factory()->create();

        // First borrowing succeeds and takes the last copy.
        $this->actingAs($this->petugas())->post('/loans', ['member_id' => $first->id, 'book_id' => $book->id])->assertRedirect();

        // The next request for the same book must be rejected with stok habis.
        $this->actingAs($this->petugas())->post('/loans', ['member_id' => $second->id, 'book_id' => $book->id])
            ->assertSessionHasErrors('book_id');

        $this->assertSame(0, $book->fresh()->stock);
        $this->assertSame(1, Loan::where('book_id', $book->id)->count());
    }

    public function test_returning_a_loan_restores_stock_and_sets_status()
    {
        $book = Book::factory()->create(['stock' => 1]);
        $member = Member::factory()->create();

        $this->actingAs($this->petugas())->post('/loans', ['member_id' => $member->id, 'book_id' => $book->id])->assertRedirect();
        $this->assertSame(0, $book->fresh()->stock);

        $loan = Loan::where('book_id', $book->id)->first();

        $this->actingAs($this->petugas())->patch("/loans/{$loan->id}/return")
            ->assertRedirect(route('loans.index', absolute: false));

        $loan->refresh();
        $this->assertSame(Loan::STATUS_RETURNED, $loan->status);
        $this->assertTrue($loan->returned_at->equalTo(Carbon::today()));
        $this->assertSame(0, $loan->fine_amount);
        $this->assertSame(1, $book->fresh()->stock);
    }

    public function test_late_return_charges_thousand_per_day_computed_on_the_server()
    {
        $book = Book::factory()->create(['stock' => 3]);
        $member = Member::factory()->create();

        $loan = Loan::create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'borrowed_at' => Carbon::today()->subDays(Loan::LOAN_DAYS + 4),
            'due_at' => Carbon::today()->subDays(4),
            'status' => Loan::STATUS_BORROWED,
            'fine_amount' => 0,
        ]);

        $this->actingAs($this->petugas())->patch("/loans/{$loan->id}/return")->assertRedirect();

        $this->assertSame(4 * Loan::FINE_PER_DAY, $loan->fresh()->fine_amount);
        $this->assertSame(4, $book->fresh()->stock);
    }

    public function test_second_return_attempt_is_rejected_so_stock_is_not_added_twice()
    {
        $book = Book::factory()->create(['stock' => 2]);
        $member = Member::factory()->create();

        $loan = $this->activeLoanFor($member, $book);
        $loan->update([
            'status' => Loan::STATUS_RETURNED,
            'returned_at' => Carbon::today(),
        ]);

        $stockBefore = $book->fresh()->stock;

        $this->actingAs($this->petugas())->patch("/loans/{$loan->id}/return")
            ->assertSessionHasErrors('loan');

        $this->assertSame($stockBefore, $book->fresh()->stock);
        $this->assertSame(Loan::STATUS_RETURNED, $loan->fresh()->status);
        $this->assertSame(1, Loan::where('book_id', $book->id)->where('status', Loan::STATUS_RETURNED)->count());
    }

    public function test_loans_index_searches_and_filters()
    {
        $petugas = $this->petugas();
        $target = Member::factory()->create(['name' => 'Zebra Satu', 'code' => 'MBR-ZBR1']);
        $book = Book::factory()->create(['title' => 'Zebra di Rimba']);

        $this->activeLoanFor($target, $book);
        Loan::factory()->count(12)->create();

        $this->actingAs($petugas)->get('/loans?search=Zebra')->assertOk()->assertInertia(
            fn ($page) => $page
                ->component('loans/Index')
                ->where('loans.total', 1)
                ->where('loans.data.0.member.name', 'Zebra Satu')
        );

        $this->actingAs($petugas)->get('/loans?status=dipinjam')->assertOk()->assertInertia(
            fn ($page) => $page->where('loans.per_page', 10)
        );

        $this->actingAs($petugas)->get('/loans?status=dikembalikan')->assertOk()->assertInertia(
            fn ($page) => $page->where('loans.total', 0)
        );
    }

    public function test_seeded_loans_exist_and_stock_stays_consistent()
    {
        $this->seed();

        $this->assertGreaterThanOrEqual(5, Loan::count());

        $active = Loan::where('status', Loan::STATUS_BORROWED)->get();

        foreach ($active as $loan) {
            $this->assertSame(0, $loan->fine_amount);
            $this->assertNull($loan->returned_at);
        }

        foreach (Loan::where('status', Loan::STATUS_RETURNED)->get() as $loan) {
            $this->assertNotNull($loan->returned_at);
        }
    }
}
