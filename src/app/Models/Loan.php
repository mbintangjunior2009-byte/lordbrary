<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Loan extends Model
{
    public const STATUS_BORROWED = 'dipinjam';

    public const STATUS_RETURNED = 'dikembalikan';

    public const FINE_PER_DAY = 1000;

    public const LOAN_DAYS = 7;

    public const MAX_ACTIVE_LOANS = 3;

    /** @use HasFactory<\Database\Factories\LoanFactory> */
    use HasFactory;

    protected $fillable = [
        'member_id',
        'book_id',
        'borrowed_at',
        'due_at',
        'returned_at',
        'status',
        'fine_amount',
    ];

    protected function casts(): array
    {
        return [
            'borrowed_at' => 'date',
            'due_at' => 'date',
            'returned_at' => 'date',
            'fine_amount' => 'integer',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * Server-side fine for this loan, counted in whole days past the due date
     * (Rp1.000 per late day) as of the given date (defaults to today).
     */
    public function calculateFine(?Carbon $asOf = null): int
    {
        $asOf ??= Carbon::today();

        if ($asOf->lessThanOrEqualTo($this->due_at)) {
            return 0;
        }

        $lateDays = (int) abs($this->due_at->diffInDays($asOf));

        return max(0, $lateDays) * self::FINE_PER_DAY;
    }
}
