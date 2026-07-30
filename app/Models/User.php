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
        'name',
        'role',
        'jurusan',
        'kelas',
        'username',
        'email',
        'nisn',
        'password',
    ];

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
        return $this->role === 'admin';
    }
}
