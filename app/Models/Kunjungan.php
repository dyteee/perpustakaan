<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kunjungan extends Model
{
    protected $table = 'kunjungan';
    public $timestamps = false;
    
    protected $fillable = [
        'user_id',
        'username',
        'jurusan',
        'kelas',
        'role',
        'tgl_kunjung',
        'created_at'
    ];
    
    const UPDATED_AT = null;

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
