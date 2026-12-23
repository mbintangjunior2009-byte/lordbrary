<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with at least five rows per table.
     */
    public function run(): void
    {
        $accounts = [
            ['email' => 'admin@perpus.test', 'name' => 'Admin Perpustakaan', 'role' => User::ROLE_ADMIN],
            ['email' => 'petugas@perpus.test', 'name' => 'Petugas Perpustakaan', 'role' => User::ROLE_PETUGAS],
            ['email' => 'petugas2@perpus.test', 'name' => 'Petugas Dua', 'role' => User::ROLE_PETUGAS],
            ['email' => 'petugas3@perpus.test', 'name' => 'Petugas Tiga', 'role' => User::ROLE_PETUGAS],
            ['email' => 'petugas4@perpus.test', 'name' => 'Petugas Empat', 'role' => User::ROLE_PETUGAS],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make('password'),
                    'role' => $account['role'],
                    'email_verified_at' => now(),
                ],
            );
        }

        $categoryNames = ['Filsafat', 'Sains', 'Sejarah', 'Novel', 'Puisi', 'Komik'];

        foreach ($categoryNames as $name) {
            Category::updateOrCreate(['name' => $name]);
        }

        $categories = Category::all();
        $authors = ['Andrea Hirata', 'Tere Liye', 'Pramoedya Ananta Toer', 'Dewi Lestari', 'Habiburrahman El Shirazy', 'Raditya Dika'];

        foreach ($categories as $index => $category) {
            foreach (range(1, 2) as $copy) {
                Book::firstOrCreate(
                    ['code' => sprintf('BK-%s%02d', strtoupper(substr(preg_replace('/\s+/', '', $category->name), 0, 3)), ($index + 1) * 10 + $copy)],
                    [
                        'category_id' => $category->id,
                        'title' => sprintf('Buku %s #%d', $category->name, $copy),
                        'author' => $authors[($index + $copy) % count($authors)],
                        'publisher' => 'Penerbit Nusantara',
                        'year' => 2000 + $index * 4 + $copy,
                        'stock' => 4,
                    ],
                );
            }
        }

        foreach (range(1, 8) as $i) {
            Member::updateOrCreate(
                ['code' => sprintf('MBR-%03d', $i)],
                [
                    'name' => sprintf('Anggota Contoh %d', $i),
                    'email' => sprintf('anggota%d@contoh.test', $i),
                    'phone' => sprintf('08%09d', $i),
                    'address' => sprintf('Jl. Perpustakaan No. %d', $i),
                ],
            );
        }

        $members = Member::orderBy('id')->get();
        $books = Book::orderBy('id')->get();

        // Five historical loans, two of them returned late with a fine.
        $history = [
            ['member' => 0, 'book' => 0, 'borrowed' => 12, 'due' => 5, 'returned' => 2],   // 3 hari telat
            ['member' => 1, 'book' => 1, 'borrowed' => 11, 'due' => 4, 'returned' => 1],   // 3 hari telat
            ['member' => 2, 'book' => 2, 'borrowed' => 9, 'due' => 2, 'returned' => 1],     // tepat waktu
            ['member' => 3, 'book' => 3, 'borrowed' => 20, 'due' => 13, 'returned' => 13],  // tepat waktu
            ['member' => 4, 'book' => 4, 'borrowed' => 8, 'due' => 1, 'returned' => 0],    // tepat waktu
        ];

        foreach ($history as $row) {
            $borrowedAt = today()->subDays($row['borrowed']);
            $dueAt = $borrowedAt->copy()->addDays(Loan::LOAN_DAYS);
            $returnedAt = today()->subDays($row['returned']);
            $lateDays = max(0, (int) abs($dueAt->diffInDays($returnedAt)));

            Loan::updateOrCreate(
                [
                    'member_id' => $members[$row['member']]->id,
                    'book_id' => $books[$row['book']]->id,
                    'borrowed_at' => $borrowedAt->toDateString(),
                ],
                [
                    'due_at' => $dueAt->toDateString(),
                    'returned_at' => $returnedAt->toDateString(),
                    'status' => Loan::STATUS_RETURNED,
                    'fine_amount' => $lateDays * Loan::FINE_PER_DAY,
                ],
            );
        }

        // Two active borrowings; the corresponding stock is taken from the books.
        foreach ([[5, 5], [6, 6]] as [$memberIndex, $bookIndex]) {
            $book = $books[$bookIndex];

            $loan = Loan::firstOrCreate(
                [
                    'member_id' => $members[$memberIndex]->id,
                    'book_id' => $book->id,
                    'status' => Loan::STATUS_BORROWED,
                ],
                [
                    'borrowed_at' => today()->subDays(2)->toDateString(),
                    'due_at' => today()->addDays(5)->toDateString(),
                    'returned_at' => null,
                    'fine_amount' => 0,
                ],
            );

            if ($loan->wasRecentlyCreated && $book->stock > 0) {
                $book->decrement('stock');
            }
        }
    }
}
