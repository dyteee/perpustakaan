<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';
    
    // The legacy table does not have created_at and updated_at
    public $timestamps = false;

    protected $fillable = [
        'kode_anggota',
        'role',
        'jurusan',
        'kelas',
        'username',
        'email',
        'nisn',
        'nis',
        'password',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->kode_anggota)) {
                $user->kode_anggota = self::generateNextMemberCode();
            }
        });
    }

    /**
     * Hasilkan kode anggota berikutnya untuk tahun berjalan (format YYYY-NNNNNN, mis. 2026-000001).
     */
    public static function generateNextMemberCode(?string $year = null): string
    {
        $year = $year ?: date('Y');
        $maxSeq = self::where('kode_anggota', 'LIKE', "{$year}-%")
            ->selectRaw("MAX(CAST(SUBSTRING_INDEX(kode_anggota, '-', -1) AS UNSIGNED)) as max_seq")
            ->value('max_seq');
        $nextSeq = intval($maxSeq ?? 0) + 1;
        return $year . '-' . str_pad((string)$nextSeq, 6, '0', STR_PAD_LEFT);
    }

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function peminjaman()
    {
        return $this->hasMany(Peminjaman::class);
    }
    
    public function kunjungan()
    {
        return $this->hasMany(Kunjungan::class);
    }

    public function loans()
    {
        return $this->hasMany(Loan::class);
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    /**
     * Cek apakah user adalah admin.
     */
    public function isAdmin(): bool
    {
        return strtolower(trim($this->role ?? '')) === 'admin';
    }

    /**
     * Mendapatkan kode anggota unik (format YYYY-NNNNNN, misal 2026-000001).
     */
    public function getMemberCodeAttribute(): string
    {
        if (!empty($this->kode_anggota)) {
            return $this->kode_anggota;
        }
        return date('Y') . '-' . str_pad((string)$this->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Cari user berdasarkan scan kode anggota (2026-000001), NISN, Member Code lama (MBR-XXXX), ID, atau Username.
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

        // 1. Cek kode anggota baru (mis. 2026-000001, 2027-000001)
        if (preg_match('/^\d{4}-\d{4,}$/', $code)) {
            $user = self::where('kode_anggota', $code)->first();
            if ($user) {
                return $user;
            }
        }

        // 2. Kompatibilitas mundur kode MBR-000123 atau USR-123
        if (preg_match('/^(MBR|USR)-?(\d+)$/i', $code, $matches)) {
            $user = self::find(intval($matches[2]));
            if ($user) {
                return $user;
            }
        }

        // 2. Cek NISN exact
        $user = self::where('nisn', $code)->first();
        if ($user) {
            return $user;
        }

        // 3. Cek ID langsung jika berupa angka
        if (ctype_digit($code)) {
            $user = self::find(intval($code));
            if ($user) {
                return $user;
            }
        }

        // 4. Cek Username exact
        $user = self::where('username', $code)->first();
        if ($user) {
            return $user;
        }

        // 5. Fallback pencarian parsial username / email
        return self::where('username', 'LIKE', "%{$code}%")
            ->orWhere('email', 'LIKE', "%{$code}%")
            ->first();
    }
}
