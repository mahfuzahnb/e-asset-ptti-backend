<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'id_purchase',
        'id_item',
        'end_period',
        'current_period',
        'unit_price',
    ];

    protected function casts(): array
    {
        return [
            'end_period' => 'date',
        ];
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'id_purchase');
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'id_item');
    }
}