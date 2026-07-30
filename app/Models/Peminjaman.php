<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Peminjaman extends Model
{
    protected $table = 'peminjaman';
    public $timestamps = false;
    
    protected $fillable = [
        'user_id',
        'username',
        'role',
        'buku_id',
        'judul_buku',
        'kategori_buku',
        'tgl_pinjam',
        'tgl_kembali',
        'tgl_kembali_aktual',
        'status',
        'denda',
        'denda_lunas'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function buku()
    {
        return $this->belongsTo(Buku::class);
    }
}
