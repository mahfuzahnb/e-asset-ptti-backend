<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'id_stock',
        'id_purchase',
        'id_distribution',
        'movement_type',
        'quantity',
        'qty_before',
        'qty_after',
        'notes',
        'created_by',
    ];

    public function stock()
    {
        return $this->belongsTo(Stock::class, 'id_stock');
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'id_purchase');
    }

    // public function distribution()
    // {
    //     return $this->belongsTo(Distribution::class, 'id_distribution');
    // }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}