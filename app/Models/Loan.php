<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'book_id',
        'book_copy_code',
        'copy_number',
        'loan_date',
        'due_date',
        'return_date',
        'status',
        'fine',
    ];

    protected function casts(): array
    {
        return [
            'loan_date' => 'date',
            'due_date' => 'date',
            'return_date' => 'date',
        ];
    }

    /**
     * Get the user who made the loan.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the book that was loaned.
     */
    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * Cek apakah peminjaman sudah melewati batas waktu.
     */
    public function isOverdue(): bool
    {
        if ($this->status === 'returned') {
            return false;
        }

        return $this->due_date && Carbon::now()->gt($this->due_date);
    }

    /**
     * Hitung denda keterlambatan (Rp1.000 per hari).
     */
    public function calculateFine(): int
    {
        if (!$this->due_date) {
            return 0;
        }

        $returnDate = $this->return_date ?? Carbon::now();

        if ($returnDate->lte($this->due_date)) {
            return 0;
        }

        $daysLate = $returnDate->diffInDays($this->due_date);
        $settingsFile = base_path('resources/legacy/settings.json');
        $finePerDay = 500;
        if (file_exists($settingsFile)) {
            $set = json_decode(file_get_contents($settingsFile), true);
            if (isset($set['denda_per_hari'])) {
                $finePerDay = intval($set['denda_per_hari']);
            }
        }
        
        return $daysLate * $finePerDay; // Rp 500/hari by default
    }

    /**
     * Accessor untuk fine_amount agar seragam di view.
     */
    public function getFineAmountAttribute(): int
    {
        return $this->fine ?? 0;
    }

    /**
     * Hitung berapa hari keterlambatan saat ini.
     */
    public function getDaysLateAttribute(): int
    {
        if (!$this->due_date) {
            return 0;
        }

        $compareDate = ($this->status === 'returned' && $this->return_date) ? $this->return_date : Carbon::now();
        if ($compareDate->lte($this->due_date)) {
            return 0;
        }

        return $compareDate->diffInDays($this->due_date);
    }

    /**
     * Temukan pinjaman aktif untuk sebuah buku berdasarkan ID buku dan/atau kode eksemplar unik.
     */
    public static function findActiveLoanByBook(int $bookId, ?string $copyBarcode = null): ?self
    {
        $query = self::with(['user', 'book'])
            ->where('book_id', $bookId)
            ->where('status', 'borrowed');

        if ($copyBarcode) {
            $copyMatch = (clone $query)->where('book_copy_code', $copyBarcode)->latest('loan_date')->first();
            if ($copyMatch) {
                return $copyMatch;
            }
        }

        return $query->latest('loan_date')->first();
    }
}

