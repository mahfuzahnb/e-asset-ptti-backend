<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Consumable extends Model
{
    protected $fillable = [
        'id_item',
        'id_unit',
        'qty',
        'value',
        'value_per_unit_goods',
        'last_update_by',
        'Managed_by',
    ];

   public function item()
    {
        return $this->belongsTo(Item::class, 'id_item');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'id_unit');
    }

    public function lastUpdatedBy()
    {
        return $this->belongsTo(User::class, 'last_update_by');
    }

    public function managedBy()
    {
        return $this->belongsTo(\App\Models\Department::class, 'Managed_by');
    }

    public function movements()
    {
        return $this->hasMany(ConsumableMovement::class, 'id_consumable');
    }
}
