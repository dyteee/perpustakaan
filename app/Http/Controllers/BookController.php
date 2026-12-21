<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BookController extends Controller
{
    /**
     * Menampilkan daftar buku perpustakaan.
     */
    public function index(Request $request): View
    {
        $query = Book::with('category')->latest();

        if ($search = $request->input('search')) {
            $query->where('title', 'like', "%{$search}%")
                  ->orWhere('author', 'like', "%{$search}%");
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        $books = $query->paginate(10)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('books.index', compact('books', 'categories'));
    }

    /**
     * Menampilkan form untuk menambah buku baru.
     */
    public function create(): View
    {
        $categories = Category::orderBy('name')->get();

        return view('books.create', compact('categories'));
    }

    /**
     * Menyimpan buku baru ke database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBook($request);

        if ($request->hasFile('cover_image')) {
            $validated['cover_image'] = $request->file('cover_image')
                ->store('books/covers', 'public');
        }

        Book::create($validated);

        return redirect()->route('books.index')->with('success', 'Buku berhasil ditambahkan.');
    }

    /**
     * Menampilkan detail satu buku.
     */
    public function show(Book $book): View
    {
        $book->load('category');

        return view('books.show', compact('book'));
    }

    /**
     * Menampilkan form untuk mengedit buku.
     */
    public function edit(Book $book): View
    {
        $categories = Category::orderBy('name')->get();

        return view('books.edit', compact('book', 'categories'));
    }

    /**
     * Memperbarui data buku di database.
     */
    public function update(Request $request, Book $book): RedirectResponse
    {
        $validated = $this->validateBook($request, $book->id);

        if ($request->hasFile('cover_image')) {
            // Hapus gambar lama agar tidak menumpuk file yang tidak terpakai.
            if ($book->cover_image) {
                Storage::disk('public')->delete($book->cover_image);
            }

            $validated['cover_image'] = $request->file('cover_image')
                ->store('books/covers', 'public');
        }

        $book->update($validated);

        return redirect()->route('books.index')->with('success', 'Buku berhasil diperbarui.');
    }

    /**
     * Menghapus buku dari database.
     */
    public function destroy(Book $book): RedirectResponse
    {
        if ($book->cover_image) {
            Storage::disk('public')->delete($book->cover_image);
        }

        $book->delete();

        return redirect()->route('books.index')->with('success', 'Buku berhasil dihapus.');
    }

    /**
     * Validasi data input buku, dipakai bersama oleh store() dan update().
     */
    private function validateBook(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'year_published' => [
                'required',
                'digits:4',
                'integer',
                'min:1500',
                'max:' . (date('Y') + 1),
            ],
            'isbn' => [
                'required',
                'string',
                'max:20',
                $ignoreId
                    ? "unique:books,isbn,{$ignoreId}"
                    : 'unique:books,isbn',
            ],
            'call_number' => ['nullable', 'string', 'max:50'],
            'category_id' => ['required', 'exists:categories,id'],
            'cover_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048', // dalam kilobyte (maks. 2MB)
            ],
        ], [
            'title.required' => 'Judul buku wajib diisi.',
            'title.max' => 'Judul buku maksimal 255 karakter.',

            'author.required' => 'Nama penulis wajib diisi.',
            'author.max' => 'Nama penulis maksimal 255 karakter.',

            'description.max' => 'Deskripsi maksimal 2000 karakter.',

            'year_published.required' => 'Tahun terbit wajib diisi.',
            'year_published.digits' => 'Tahun terbit harus terdiri dari 4 digit angka.',
            'year_published.integer' => 'Tahun terbit harus berupa angka.',
            'year_published.min' => 'Tahun terbit tidak valid.',
            'year_published.max' => 'Tahun terbit tidak boleh lebih dari tahun depan.',

            'isbn.required' => 'ISBN wajib diisi.',
            'isbn.max' => 'ISBN maksimal 20 karakter.',
            'isbn.unique' => 'ISBN ini sudah digunakan oleh buku lain.',

            'call_number.max' => 'Nomor panggil maksimal 50 karakter.',

            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid.',

            'cover_image.image' => 'File yang diunggah harus berupa gambar.',
            'cover_image.mimes' => 'Format gambar harus salah satu dari: JPG, JPEG, PNG, atau WEBP.',
            'cover_image.max' => 'Ukuran gambar maksimal 2MB.',
        ]);
    }
}
