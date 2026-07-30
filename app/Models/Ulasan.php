<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ulasan extends Model
{
    protected $table = 'ulasan';
    public $timestamps = false;
    
    protected $fillable = [
        'buku_id',
        'user_id',
        'username',
        'role',
        'rating',
        'komentar',
        'created_at'
    ];
    
    const UPDATED_AT = null;

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function buku()
    {
        return $this->belongsTo(Buku::class);
    }
}
