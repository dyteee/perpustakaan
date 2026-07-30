<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Book extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'author', 'description', 'year_published', 'isbn', 'call_number', 'category_id', 'cover_image', 'pdf_file', 'stock'];

    /**
     * Mengambil URL publik file PDF buku.
     * Mengembalikan null jika buku belum memiliki file PDF.
     */
    public function getPdfFileUrlAttribute(): ?string
    {
        return $this->pdf_file
            ? Storage::disk('public')->url($this->pdf_file)
            : null;
    }

    /**
     * Mengambil URL publik gambar sampul buku.
     * Mengembalikan null jika buku belum memiliki gambar sampul.
     */
    public function getCoverImageUrlAttribute(): ?string
    {
        return $this->cover_image
            ? Storage::disk('public')->url($this->cover_image)
            : null;
    }

    /**
     * Get the category that the book belongs to.
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the loans for this book.
     */
    public function loans()
    {
        return $this->hasMany(Loan::class);
    }

    /**
     * Get the users that have borrowed the book.
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'loans')->withPivot('loan_date', 'return_date')
            ->withTimestamps();
    }

    /**
     * Cek apakah buku masih tersedia untuk dipinjam.
     */
    public function isAvailable(): bool
    {
        $activeLoanCount = $this->loans()->where('status', 'borrowed')->count();
        return ($this->stock - $activeLoanCount) > 0;
    }

    /**
     * Mendapatkan jumlah stok yang tersedia.
     */
    public function getAvailableStockAttribute(): int
    {
        $activeLoanCount = $this->loans()->where('status', 'borrowed')->count();
        return max(0, $this->stock - $activeLoanCount);
    }
}
