<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'visit_date'];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
        ];
    }

    /**
     * Get the user who made the visit.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
