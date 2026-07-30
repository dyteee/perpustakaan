<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Book;
use App\Models\Category;

class BookTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_create_a_book()
    {
        $category = Category::create(['name' => 'Fiction']);
        
        $book = Book::create([
            'title' => 'Harry Potter',
            'author' => 'J.K. Rowling',
            'description' => 'A magical book',
            'year_published' => 1997,
            'isbn' => '978-0747532699',
            'category_id' => $category->id,
            'cover_image' => null
        ]);

        $this->assertDatabaseHas('books', [
            'title' => 'Harry Potter'
        ]);
        
        $this->assertEquals('J.K. Rowling', $book->author);
    }
}
