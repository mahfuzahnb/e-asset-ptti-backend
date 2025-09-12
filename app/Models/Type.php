<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Type extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'usage_time' => 'integer', // opsional
    ];

    public function items()
    {
        return $this->hasMany(Item::class, 'id_type');
    }
}
