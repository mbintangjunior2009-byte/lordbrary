<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    public function index(Request $request): Response
    {
        $search = (string) $request->query('search', '');
        $status = (string) $request->query('status', '');

        $loans = Loan::query()
            ->with(['member:id,code,name', 'book:id,code,title'])
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('member', fn ($member) => $member->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                    ->orWhereHas('book', fn ($book) => $book->where('title', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('loans/Index', [
            'loans' => $loans,
            'filters' => ['search' => $search, 'status' => $status],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('loans/Create', [
            'members' => Member::orderBy('name')->get(['id', 'code', 'name']),
            'books' => Book::with('category:id,name')->orderBy('title')->get(['id', 'code', 'title', 'stock', 'category_id']),
            'loanDays' => Loan::LOAN_DAYS,
        ]);
    }

    /**
     * Record a new borrowing.
     *
     * Runs inside a database transaction with row locks on both the book and
     * the member, so concurrent requests cannot oversell the last copy or
     * push a member past the active loan limit.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'member_id' => ['required', 'integer', Rule::exists('members', 'id')],
            'book_id' => ['required', 'integer', Rule::exists('books', 'id')],
        ]);

        $dueAt = Carbon::today()->addDays(Loan::LOAN_DAYS);

        DB::transaction(function () use ($validated, $dueAt) {
            $book = Book::whereKey($validated['book_id'])->lockForUpdate()->firstOrFail();
            $member = Member::whereKey($validated['member_id'])->lockForUpdate()->firstOrFail();

            if ((int) $book->stock <= 0) {
                throw ValidationException::withMessages([
                    'book_id' => 'Stok buku habis, peminjaman tidak bisa dilakukan.',
                ]);
            }

            $activeLoans = Loan::query()
                ->where('member_id', $member->id)
                ->where('status', Loan::STATUS_BORROWED)
                ->lockForUpdate()
                ->count();

            if ($activeLoans >= Loan::MAX_ACTIVE_LOANS) {
                throw ValidationException::withMessages([
                    'member_id' => 'Anggota ini sudah memiliki '.Loan::MAX_ACTIVE_LOANS.' peminjaman aktif.',
                ]);
            }

            Loan::create([
                'member_id' => $member->id,
                'book_id' => $book->id,
                'borrowed_at' => Carbon::today(),
                'due_at' => $dueAt,
                'returned_at' => null,
                'status' => Loan::STATUS_BORROWED,
                'fine_amount' => 0,
            ]);

            $book->decrement('stock');
        });

        return to_route('loans.index')->with('success', 'Peminjaman berhasil dicatat.');
    }

    /**
     * Return a borrowed book.
     *
     * The loan row and its book row are locked for update; a second return
     * attempt is rejected so stock is never incremented twice, and the fine
     * is computed server-side from the stored due date.
     */
    public function returnLoan(Request $request, Loan $loan): RedirectResponse
    {
        $fineAmount = 0;

        DB::transaction(function () use ($loan, &$fineAmount) {
            $loan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();
            $book = Book::whereKey($loan->book_id)->lockForUpdate()->firstOrFail();

            if ($loan->status === Loan::STATUS_RETURNED) {
                throw ValidationException::withMessages([
                    'loan' => 'Peminjaman ini sudah dikembalikan sebelumnya.',
                ]);
            }

            $fineAmount = $loan->calculateFine();

            $loan->update([
                'returned_at' => Carbon::today(),
                'status' => Loan::STATUS_RETURNED,
                'fine_amount' => $fineAmount,
            ]);

            $book->increment('stock');
        });

        $message = 'Pengembalian berhasil dicatat.';

        if ($fineAmount > 0) {
            $message .= sprintf(' Denda terlambat: Rp%s.', number_format((float) $fineAmount, 0, ',', '.'));
        }

        return to_route('loans.index')->with('success', $message);
    }
}
