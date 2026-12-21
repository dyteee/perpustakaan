<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Book extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'author', 'description', 'year_published', 'isbn', 'call_number', 'category_id', 'cover_image', 'stock'];

    /**
     * Mengambil URL publik gambar sampul buku.
     * Mengembalikan null jika buku belum memiliki gambar sampul.
     */
    public function getCoverImageUrlAttribute(): ?string
    {
        if (!$this->cover_image) {
            return null;
        }

        if (file_exists(public_path('uploads/' . $this->cover_image))) {
            return asset('uploads/' . $this->cover_image);
        }

        return Storage::disk('public')->url($this->cover_image);
    }

    /**
     * Mendapatkan kode unik buku untuk Barcode dan QR Scanner.
     * Contoh: BK-000150
     */
    public function getBookCodeAttribute(): string
    {
        return 'BK-' . str_pad($this->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Mendapatkan barcode eksemplar/salinan tertentu.
     * Contoh: BK-000150-01, BK-000150-02
     */
    public function getCopyBarcode(int $copyNumber = 1): string
    {
        return sprintf('BK-%06d-%02d', $this->id, max(1, $copyNumber));
    }

    /**
     * Parse kode barcode apakah berupa kode eksemplar unik atau kode buku standar.
     * Return: ['book_id' => int, 'copy_number' => int|null, 'copy_barcode' => string, 'is_copy' => bool]
     */
    public static function parseCopyCode(?string $code): array
    {
        if (!$code) {
            return ['book_id' => 0, 'copy_number' => null, 'copy_barcode' => '', 'is_copy' => false];
        }

        $code = trim($code);
        if (preg_match('/^BK-?(\d+)(?:-(\d+))?$/i', $code, $m)) {
            $bookId = intval($m[1]);
            $copyNumber = isset($m[2]) && $m[2] !== '' ? intval($m[2]) : null;
            return [
                'book_id' => $bookId,
                'copy_number' => $copyNumber,
                'copy_barcode' => $copyNumber !== null ? sprintf('BK-%06d-%02d', $bookId, $copyNumber) : sprintf('BK-%06d', $bookId),
                'is_copy' => $copyNumber !== null,
            ];
        }

        return ['book_id' => 0, 'copy_number' => null, 'copy_barcode' => '', 'is_copy' => false];
    }

    /**
     * Menemukan buku berdasarkan berbagai format kode:
     * - Copy Code (BK-000150-01, BK-150-2)
     * - Book Code (BK-000150 atau BK-150)
     * - ID buku langsung (150)
     * - Nomor Panggil / Call Number (415.C1-C40)
     * - ISBN (978-602-000150 atau tanpa strip)
     */
    public static function findByCode(?string $code): ?self
    {
        if (!$code) {
            return null;
        }

        $code = trim($code);
        if ($code === '') {
            return null;
        }

        // 1. Cek format BK-000150-01 (Eksemplar) atau BK-000150 / BK-150
        if (preg_match('/^BK-?(\d+)(?:-(\d+))?$/i', $code, $matches)) {
            $book = self::find(intval($matches[1]));
            if ($book) {
                return $book;
            }
        }

        // 2. Cek ID langsung jika berupa angka
        if (ctype_digit($code)) {
            $book = self::find(intval($code));
            if ($book) {
                return $book;
            }
        }

        // 3. Cek nomor panggil (call_number) exact
        $book = self::where('call_number', $code)->first();
        if ($book) {
            return $book;
        }

        // 4. Cek ISBN (exact & cleaned)
        $cleanCode = preg_replace('/[^0-9A-Za-z]/', '', $code);
        $book = self::where('isbn', $code)
            ->orWhereRaw("REPLACE(REPLACE(isbn, '-', ''), ' ', '') = ?", [$cleanCode])
            ->first();
        if ($book) {
            return $book;
        }

        // 5. Fallback pencarian parsial nomor panggil / judul
        return self::where('call_number', 'LIKE', "%{$code}%")
            ->orWhere('title', 'LIKE', "%{$code}%")
            ->first();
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
