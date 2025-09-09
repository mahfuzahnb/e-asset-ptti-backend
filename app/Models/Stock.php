<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    use HasFactory;

    protected $fillable = [
        'id_item',
        'id_location',
        'qty_available',
        'qty_reserved',
        'qty_total',
        'minimum_threshold',
        'id_status',
        'last_updated_by',
    ];

    public function item()
    {
        return $this->belongsTo(Item::class, 'id_item');
    }

    public function location()
    {
        return $this->belongsTo(Location::class, 'id_location');
    }

    public function status()
    {
        return $this->belongsTo(ItemStatus::class, 'id_status');
    }

    public function lastUpdatedBy()
    {
        return $this->belongsTo(User::class, 'last_updated_by');
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class, 'id_stock');
    }
}