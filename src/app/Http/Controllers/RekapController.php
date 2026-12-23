<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RekapController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $now = Carbon::now();

        $year = (int) $request->query('year', $now->year);
        $month = (int) $request->query('month', $now->month);

        // Clamp to valid range.
        $month = max(1, min(12, $month));
        $year = max(2000, min(2100, $year));

        // Date range for the selected month (portable: works on MySQL & SQLite).
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->endOfDay();

        // ── Peminjaman per hari dalam bulan yang dipilih ──────────────────────
        // Grouped by borrowed_at (tanggal pinjam), counts how many loans started
        // on each calendar day.
        $loansByDay = Loan::query()
            ->select(
                DB::raw('DATE(borrowed_at) as date'),
                DB::raw('COUNT(*) as total_loans'),
            )
            ->whereBetween('borrowed_at', [$start, $end])
            ->groupBy(DB::raw('DATE(borrowed_at)'))
            ->orderBy('date')
            ->get();

        // ── Denda per hari dalam bulan yang dipilih ───────────────────────────
        // Grouped by returned_at (tanggal kembali), sums the fine that was charged
        // on each calendar day.  Only returned loans have a non-null returned_at.
        $finesByDay = Loan::query()
            ->select(
                DB::raw('DATE(returned_at) as date'),
                DB::raw('SUM(fine_amount) as total_fines'),
            )
            ->whereNotNull('returned_at')
            ->where('fine_amount', '>', 0)
            ->whereBetween('returned_at', [$start, $end])
            ->groupBy(DB::raw('DATE(returned_at)'))
            ->orderBy('date')
            ->get();

        // ── Monthly totals ────────────────────────────────────────────────────
        $monthlyLoans = (int) $loansByDay->sum('total_loans');
        $monthlyFines = (int) $finesByDay->sum('total_fines');

        // ── Year range for the filter dropdown ───────────────────────────────
        // Pull the earliest year from the DB (portable: SQLite & MySQL both have
        // strftime/YEAR on date columns, but we just grab the raw date string
        // and extract the year in PHP instead of relying on a DB function).
        $minYear = (function () use ($now): int {
            $earliest = Loan::orderBy('borrowed_at')->value('borrowed_at');

            return $earliest
                ? (int) Carbon::parse($earliest)->format('Y')
                : $now->year;
        })();

        $years = range(min($minYear, $now->year), $now->year);

        return Inertia::render('Rekap', [
            'filters' => [
                'year' => $year,
                'month' => $month,
            ],
            'loansByDay' => $loansByDay,
            'finesByDay' => $finesByDay,
            'summary' => [
                'totalLoans' => $monthlyLoans,
                'totalFines' => $monthlyFines,
            ],
            'years' => array_values($years),
        ]);
    }
}
