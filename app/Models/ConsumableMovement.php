<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsumableMovement extends Model
{
    protected $fillable = [
        'id_consumable',
        'id_purchase',
        'receiver',
        'movement_type',
        'qty_before',
        'qty_after',
        'value_before',
        'value_after',
        'value_per_unit_goods_before',
        'value_per_unit_goods_after',
        'notes',
        'created_by',
    ];

    public function consumable()
    {
        return $this->belongsTo(Consumable::class, 'id_consumable');
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'id_purchase');
    }

    // public function receiver()
    // {
    //     return $this->belongsTo(User::class, 'receiver');
    // }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'receiver');
    }
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
