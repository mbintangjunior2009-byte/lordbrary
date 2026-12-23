<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardRekapTest extends TestCase
{
    use RefreshDatabase;

    // ── Dashboard ────────────────────────────────────────────────────────────

    public function test_dashboard_requires_authentication()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_returns_three_stat_cards_and_recent_loans()
    {
        $user = User::factory()->petugas()->create();

        $books = Book::factory()->count(4)->create(['stock' => 5]);
        $members = Member::factory()->count(3)->create();

        // 2 active loans, 1 returned.
        Loan::create([
            'member_id' => $members[0]->id,
            'book_id' => $books[0]->id,
            'borrowed_at' => Carbon::today(),
            'due_at' => Carbon::today()->addDays(7),
            'status' => Loan::STATUS_BORROWED,
            'fine_amount' => 0,
        ]);
        Loan::create([
            'member_id' => $members[1]->id,
            'book_id' => $books[1]->id,
            'borrowed_at' => Carbon::today(),
            'due_at' => Carbon::today()->addDays(7),
            'status' => Loan::STATUS_BORROWED,
            'fine_amount' => 0,
        ]);
        Loan::create([
            'member_id' => $members[2]->id,
            'book_id' => $books[2]->id,
            'borrowed_at' => Carbon::yesterday(),
            'due_at' => Carbon::yesterday()->addDays(7),
            'returned_at' => Carbon::today(),
            'status' => Loan::STATUS_RETURNED,
            'fine_amount' => 0,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()->assertInertia(function ($page) {
            $page->component('Dashboard')
                ->where('stats.totalBooks', 4)
                ->where('stats.totalMembers', 3)
                ->where('stats.activeLoans', 2)
                ->has('recentLoans', 3)
                ->has('recentLoans.0.member')
                ->has('recentLoans.0.book');
        });
    }

    public function test_dashboard_recent_loans_capped_at_five()
    {
        $user = User::factory()->petugas()->create();

        Loan::factory()->count(8)->create();

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertInertia(
            fn ($page) => $page->has('recentLoans', 5)
        );
    }

    public function test_dashboard_no_n_plus_one_queries_for_recent_loans()
    {
        $user = User::factory()->petugas()->create();
        Loan::factory()->count(5)->create();

        // Record query count — with eager loading it should be a small constant
        // regardless of how many loans are loaded (3 queries: loans, members, books).
        $queryCount = 0;
        \DB::listen(function () use (&$queryCount) {
            $queryCount++;
        });

        $this->actingAs($user)->get('/dashboard')->assertOk();

        // With eager loading we expect at most ~6 queries total (session, auth,
        // stats x3, recent loans x1 + 2 eager).  Any N+1 would spike this.
        $this->assertLessThanOrEqual(10, $queryCount, "Too many queries: {$queryCount}");
    }

    // ── Rekap ────────────────────────────────────────────────────────────────

    public function test_rekap_requires_authentication()
    {
        $this->get('/rekap')->assertRedirect('/login');
    }

    public function test_rekap_accessible_by_petugas_and_admin()
    {
        $petugas = User::factory()->petugas()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($petugas)->get('/rekap')->assertOk()->assertInertia(fn ($p) => $p->component('Rekap'));
        $this->actingAs($admin)->get('/rekap')->assertOk();
    }

    public function test_rekap_groups_loans_by_borrowed_at_for_selected_month()
    {
        $user = User::factory()->petugas()->create();

        $memberA = Member::factory()->create();
        $memberB = Member::factory()->create();
        $bookA = Book::factory()->create(['stock' => 5]);
        $bookB = Book::factory()->create(['stock' => 5]);

        // ── Month A: January 2026 — 3 loans on 2 different days ──
        $this->makeLoan($memberA->id, $bookA->id, '2026-01-05');
        $this->makeLoan($memberB->id, $bookB->id, '2026-01-05');
        $this->makeLoan($memberA->id, $bookA->id, '2026-01-20');

        // ── Month B: February 2026 — 2 loans ──
        $this->makeLoan($memberA->id, $bookA->id, '2026-02-10');
        $this->makeLoan($memberB->id, $bookB->id, '2026-02-10');

        // Filter for January.
        $this->actingAs($user)->get('/rekap?year=2026&month=1')->assertOk()->assertInertia(function ($page) {
            $page->component('Rekap')
                ->where('filters.year', 2026)
                ->where('filters.month', 1)
                ->where('summary.totalLoans', 3)
                // Two distinct dates → two rows.
                ->has('loansByDay', 2);
        });

        // Filter for February — different month, different data.
        $this->actingAs($user)->get('/rekap?year=2026&month=2')->assertOk()->assertInertia(function ($page) {
            $page->where('summary.totalLoans', 2)->has('loansByDay', 1);
        });
    }

    public function test_rekap_sums_fines_by_returned_at_for_selected_month()
    {
        $user = User::factory()->petugas()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create(['stock' => 5]);

        // Returned in January 2026 with a 3-day fine (Rp 3.000).
        $this->makeLoan($member->id, $book->id, '2026-01-01', '2026-01-08', '2026-01-11', 3 * Loan::FINE_PER_DAY);
        // Returned in January 2026 with a 2-day fine (Rp 2.000).
        $this->makeLoan($member->id, $book->id, '2026-01-05', '2026-01-12', '2026-01-14', 2 * Loan::FINE_PER_DAY);
        // Returned in February 2026.
        $this->makeLoan($member->id, $book->id, '2026-02-01', '2026-02-08', '2026-02-11', 3 * Loan::FINE_PER_DAY);

        $this->actingAs($user)->get('/rekap?year=2026&month=1')->assertOk()->assertInertia(function ($page) {
            // Total fines for January = 3000 + 2000 = 5000.
            $page->where('summary.totalFines', 5 * Loan::FINE_PER_DAY);
        });

        // February: only 1 fine row.
        $this->actingAs($user)->get('/rekap?year=2026&month=2')->assertOk()->assertInertia(function ($page) {
            $page->where('summary.totalFines', 3 * Loan::FINE_PER_DAY)->has('finesByDay', 1);
        });
    }

    public function test_rekap_cross_month_loans_do_not_bleed_into_each_other()
    {
        $user = User::factory()->petugas()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create(['stock' => 5]);

        // Borrowed in March, returned (with fine) in April.
        $this->makeLoan($member->id, $book->id, '2026-03-28', '2026-04-04', '2026-04-07', 3 * Loan::FINE_PER_DAY);

        // March rekap: 1 loan, 0 fines (returned_at is in April).
        $this->actingAs($user)->get('/rekap?year=2026&month=3')->assertOk()->assertInertia(function ($page) {
            $page->where('summary.totalLoans', 1)->where('summary.totalFines', 0);
        });

        // April rekap: 0 loans, 1 fine row.
        $this->actingAs($user)->get('/rekap?year=2026&month=4')->assertOk()->assertInertia(function ($page) {
            $page->where('summary.totalLoans', 0)->where('summary.totalFines', 3 * Loan::FINE_PER_DAY);
        });
    }

    public function test_rekap_empty_month_returns_zeros()
    {
        $user = User::factory()->petugas()->create();

        $this->actingAs($user)->get('/rekap?year=2025&month=6')->assertOk()->assertInertia(function ($page) {
            $page->where('summary.totalLoans', 0)
                ->where('summary.totalFines', 0)
                ->has('loansByDay', 0)
                ->has('finesByDay', 0);
        });
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function makeLoan(
        int $memberId,
        int $bookId,
        string $borrowedAt,
        ?string $dueAt = null,
        ?string $returnedAt = null,
        int $fineAmount = 0,
    ): Loan {
        return Loan::create([
            'member_id' => $memberId,
            'book_id' => $bookId,
            'borrowed_at' => $borrowedAt,
            'due_at' => $dueAt ?? Carbon::parse($borrowedAt)->addDays(Loan::LOAN_DAYS)->toDateString(),
            'returned_at' => $returnedAt,
            'status' => $returnedAt ? Loan::STATUS_RETURNED : Loan::STATUS_BORROWED,
            'fine_amount' => $fineAmount,
        ]);
    }
}
