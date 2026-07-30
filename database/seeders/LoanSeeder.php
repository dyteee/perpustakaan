<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Book;

class LoanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::where('email', 'bima@gamelab.id')->first();
        $book = Book::where('title', 'Belajar Laravel 11')->first();

        if ($user && $book) {
            if (method_exists($user, 'loans')) {
                $user->loans()->create([
                    'book_id' => $book->id,
                    'loan_date' => now()->subDays(rand(1, 14)),
                    'due_date' => now()->addDays(7),
                    'return_date' => rand(0, 1) ? now()->subDays(rand(0, 7)) : null,
                    'status' => 'borrowed',
                ]);
            }
        } else {
            if (!$user) {
                $this->command->error('User with email bima@gamelab.id not found.');
            }
            if (!$book) {
                $this->command->error('Book with title Belajar Laravel 11 not found.');
            }
        }
    }
}
