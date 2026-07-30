<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogStok extends Model
{
    protected $table = 'log_stok';
    public $timestamps = false;
    
    protected $fillable = [
        'buku_id',
        'judul_buku',
        'perubahan',
        'keterangan',
        'oleh',
        'created_at'
    ];
    
    const UPDATED_AT = null;

    public function buku()
    {
        return $this->belongsTo(Buku::class);
    }
}
