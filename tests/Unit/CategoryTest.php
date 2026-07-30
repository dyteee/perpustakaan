<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Category;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_create_a_category()
    {
        $category = Category::create([
            'name' => 'Technology'
        ]);

        $this->assertDatabaseHas('categories', [
            'name' => 'Technology'
        ]);
        
        $this->assertEquals('Technology', $category->name);
    }
}
