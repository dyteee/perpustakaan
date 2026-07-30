<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Buku extends Model
{
    protected $table = 'buku';
    public $timestamps = false;

    protected $fillable = [
        'judul',
        'penulis',
        'file_pdf',
        'jumlah_baca',
        'created_at',
        'kategori',
        'cover',
        'stok',
        'isbn',
        'tahun_terbit',
        'penerbit'
    ];

    // Although the table has created_at, it might not be managed automatically if updated_at is missing.
    // If you want Laravel to manage created_at only:
    const UPDATED_AT = null;
    
    public function peminjaman()
    {
        return $this->hasMany(Peminjaman::class);
    }
}
