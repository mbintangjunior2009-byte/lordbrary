<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        // Three stat cards — all scalar counts, no N+1.
        $totalBooks = Book::count();
        $totalMembers = Member::count();
        $activeLoans = Loan::where('status', Loan::STATUS_BORROWED)->count();

        // Five most recent loans with member and book resolved in one join each.
        $recentLoans = Loan::with([
            'member:id,code,name',
            'book:id,code,title',
        ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return Inertia::render('Dashboard', [
            'stats' => [
                'totalBooks' => $totalBooks,
                'totalMembers' => $totalMembers,
                'activeLoans' => $activeLoans,
            ],
            'recentLoans' => $recentLoans,
        ]);
    }
}
