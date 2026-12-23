<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Loan>
 */
class LoanFactory extends Factory
{
    public function definition(): array
    {
        $borrowedAt = fake()->dateTimeBetween('-30 days', '-1 day');

        return [
            'member_id' => Member::factory(),
            'book_id' => Book::factory(),
            'borrowed_at' => $borrowedAt->format('Y-m-d'),
            'due_at' => date('Y-m-d', strtotime($borrowedAt->format('Y-m-d').' +'.Loan::LOAN_DAYS.' days')),
            'returned_at' => null,
            'status' => Loan::STATUS_BORROWED,
            'fine_amount' => 0,
        ];
    }

    public function returnedLate(int $lateDays = 2): static
    {
        $dueAt = today()->subDays(20);

        return $this->state(fn () => [
            'borrowed_at' => today()->subDays(20 + Loan::LOAN_DAYS)->toDateString(),
            'due_at' => $dueAt->toDateString(),
            'returned_at' => $dueAt->copy()->addDays($lateDays)->toDateString(),
            'status' => Loan::STATUS_RETURNED,
            'fine_amount' => $lateDays * Loan::FINE_PER_DAY,
        ]);
    }
}
