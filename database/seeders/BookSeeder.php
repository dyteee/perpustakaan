<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Book;
use App\Models\Category;

class BookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $programmingCategory = Category::where('name', 'Programming')->first();

        $programmingCategory->books()->create([
            'title' => 'Belajar Laravel 11',
            'author' => 'Gamelab',
            'description' => 'Buku ini menjelaskan Fundamental Laravel 11.',
            'year_published' => 2023,
            'isbn' => '9786020000001',
        ]);
    }
}
