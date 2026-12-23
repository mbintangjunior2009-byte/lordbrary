<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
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

        foreach ($categories as $index => $category) {
            foreach (range(1, 2) as $copy) {
                Book::factory()->create([
                    'category_id' => $category->id,
                    'code' => sprintf('BK-%s%02d', strtoupper(substr(preg_replace('/\s+/', '', $category->name), 0, 3)), ($index + 1) * 10 + $copy),
                    'title' => sprintf('Buku %s #%d', $category->name, $copy),
                ]);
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
    }
}
