<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCrudTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Menyiapkan kategori yang dibutuhkan setiap test.
     */
    protected function category(): Category
    {
        return Category::create(['name' => 'Programming']);
    }

    public function test_index_menampilkan_daftar_buku(): void
    {
        $category = $this->category();
        Book::create([
            'title' => 'Laravel Up & Running',
            'author' => 'Matt Stauffer',
            'year_published' => 2015,
            'isbn' => '9795963763857',
            'category_id' => $category->id,
        ]);

        $response = $this->get(route('books.index'));

        $response->assertOk();
        $response->assertSee('Laravel Up & Running');
    }

    public function test_user_dapat_menambah_buku_baru(): void
    {
        $category = $this->category();

        $response = $this->post(route('books.store'), [
            'title' => 'Belajar Framework Laravel 11',
            'author' => 'Gamelab Indonesia',
            'year_published' => 2024,
            'isbn' => '9790584572620',
            'category_id' => $category->id,
            'description' => null,
        ]);

        $response->assertRedirect(route('books.index'));
        $response->assertSessionHas('success', 'Buku berhasil ditambahkan.');

        $this->assertDatabaseHas('books', [
            'title' => 'Belajar Framework Laravel 11',
            'isbn' => '9790584572620',
        ]);
    }

    public function test_isbn_yang_sama_tidak_boleh_dipakai_dua_kali(): void
    {
        $category = $this->category();
        Book::create([
            'title' => 'Laravel: From Apprentice to Artisan',
            'author' => 'Taylor Otwell',
            'year_published' => 2016,
            'isbn' => '9790584572611',
            'category_id' => $category->id,
        ]);

        $response = $this->post(route('books.store'), [
            'title' => 'Belajar Framework Laravel 11',
            'author' => 'Gamelab Indonesia',
            'year_published' => 2024,
            'isbn' => '9790584572611', // ISBN duplikat
            'category_id' => $category->id,
        ]);

        $response->assertSessionHasErrors('isbn');
        $this->assertDatabaseCount('books', 1);
    }

    public function test_user_dapat_melihat_detail_buku(): void
    {
        $category = $this->category();
        $book = Book::create([
            'title' => 'Belajar Framework Laravel 11',
            'author' => 'Gamelab Indonesia',
            'year_published' => 2024,
            'isbn' => '9790584572620',
            'category_id' => $category->id,
        ]);

        $response = $this->get(route('books.show', $book));

        $response->assertOk();
        $response->assertSee('Belajar Framework Laravel 11');
        $response->assertSee('Gamelab Indonesia');
    }

    public function test_user_dapat_mengubah_data_buku(): void
    {
        $category = $this->category();
        $book = Book::create([
            'title' => 'Belajar Framework Laravel 11',
            'author' => 'Gamelab Indonesia',
            'year_published' => 2024,
            'isbn' => '9790584572620',
            'category_id' => $category->id,
        ]);

        $response = $this->put(route('books.update', $book), [
            'title' => 'Belajar Framework PHP Laravel 11',
            'author' => 'Gamelab Indonesia',
            'year_published' => 2024,
            'isbn' => '9790584572620',
            'category_id' => $category->id,
        ]);

        $response->assertRedirect(route('books.index'));
        $response->assertSessionHas('success', 'Buku berhasil diperbarui.');

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => 'Belajar Framework PHP Laravel 11',
        ]);
    }

    public function test_user_dapat_menghapus_buku(): void
    {
        $category = $this->category();
        $book = Book::create([
            'title' => 'Belajar Framework PHP Laravel 11',
            'author' => 'Gamelab Indonesia',
            'year_published' => 2024,
            'isbn' => '9790584572620',
            'category_id' => $category->id,
        ]);

        $response = $this->delete(route('books.destroy', $book));

        $response->assertRedirect(route('books.index'));
        $response->assertSessionHas('success', 'Buku berhasil dihapus.');

        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_form_tambah_buku_gagal_validasi_jika_field_wajib_kosong(): void
    {
        $category = $this->category();

        $response = $this->post(route('books.store'), [
            'title' => '',
            'author' => '',
            'year_published' => '',
            'isbn' => '',
            'category_id' => $category->id,
        ]);

        $response->assertSessionHasErrors(['title', 'author', 'year_published', 'isbn']);
        $this->assertDatabaseCount('books', 0);
    }

    public function test_user_dapat_mengunggah_gambar_sampul_saat_menambah_buku(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $category = $this->category();

        $file = \Illuminate\Http\UploadedFile::fake()->image('cover.jpg', 400, 600);

        $response = $this->post(route('books.store'), [
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'year_published' => 2008,
            'isbn' => '9780132350884',
            'category_id' => $category->id,
            'cover_image' => $file,
        ]);

        $response->assertRedirect(route('books.index'));

        $book = Book::where('isbn', '9780132350884')->first();
        $this->assertNotNull($book->cover_image);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($book->cover_image);
    }

    public function test_file_yang_bukan_gambar_ditolak_validasi(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $category = $this->category();

        $file = \Illuminate\Http\UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $response = $this->post(route('books.store'), [
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'year_published' => 2008,
            'isbn' => '9780132350884',
            'category_id' => $category->id,
            'cover_image' => $file,
        ]);

        $response->assertSessionHasErrors('cover_image');
        $this->assertDatabaseCount('books', 0);
    }

    public function test_gambar_dengan_ukuran_terlalu_besar_ditolak_validasi(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $category = $this->category();

        // Buat gambar fake berukuran 3MB (melebihi batas 2MB).
        $file = \Illuminate\Http\UploadedFile::fake()->create('cover.jpg', 3072, 'image/jpeg');

        $response = $this->post(route('books.store'), [
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'year_published' => 2008,
            'isbn' => '9780132350884',
            'category_id' => $category->id,
            'cover_image' => $file,
        ]);

        $response->assertSessionHasErrors('cover_image');
        $this->assertDatabaseCount('books', 0);
    }
}
