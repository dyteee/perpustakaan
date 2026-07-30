<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Loan;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Carbon\Carbon;

class LoanTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_update_a_loan()
    {
        // Setup initial data
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Sci-Fi']);
        $book = Book::create([
            'title' => 'Dune',
            'author' => 'Frank Herbert',
            'description' => 'Desert planet',
            'year_published' => 1965,
            'isbn' => '978-0441172719',
            'category_id' => $category->id
        ]);
        
        $loan = Loan::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'loan_date' => Carbon::now()->toDateString(),
            'return_date' => Carbon::now()->addWeeks(1)->toDateString(),
        ]);

        // Update as seen in the image
        $newData = [
            'return_date' => Carbon::now()->addWeeks(2)->toDateString(), // Format tanggal yang sama dengan yang disimpam di database
        ];
        
        $loan->update($newData);
        
        $this->assertDatabaseHas("loans", $newData);
    }
}
