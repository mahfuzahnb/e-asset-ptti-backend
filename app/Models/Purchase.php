<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Purchase extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'id_item',
        'quantity',
        'total_price',
        'unit_price',
        'date',
        'method',
        'po_number',
        'invoice_number',
        'warranty_date',
        'notes',
        'evidence',
        'id_location',
    ];

    protected $casts = [
        'evidence' => 'array',
        'date' => 'date',
        'warranty_date' => 'date',
        'total_price' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'quantity' => 'integer',
    ];

    protected $dates = [
        'deleted_at',
        'date',
        'warranty_date',
    ];

    /**
     * Boot method to automatically calculate unit price
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($purchase) {
            if ($purchase->total_price && $purchase->quantity && $purchase->quantity > 0) {
                $purchase->unit_price = $purchase->total_price / $purchase->quantity;
            }
        });
    }

    /**
     * Relationship with Item model
     */
    public function item()
    {
        return $this->belongsTo(Item::class, 'id_item');
    }

    /**
     * Relationship with Location model
     */
    public function location()
    {
        return $this->belongsTo(Location::class, 'id_location');
    }

    /**
     * Scope for filtering by method
     */
    public function scopeByMethod($query, $method)
    {
        if ($method && $method !== 'all') {
            return $query->where('method', $method);
        }
        return $query;
    }

    /**
     * Scope for filtering by date range
     */
    public function scopeByDateRange($query, $dateFrom = null, $dateTo = null)
    {
        if ($dateFrom) {
            $query->where('date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->where('date', '<=', $dateTo);
        }
        return $query;
    }

    /**
     * Scope for searching
     */
    public function scopeSearch($query, $search)
    {
        if ($search) {
            return $query->where(function ($q) use ($search) {
                $q->whereHas('item', function ($itemQuery) use ($search) {
                    $itemQuery->where('name', 'like', "%{$search}%");
                })
                ->orWhere('po_number', 'like', "%{$search}%")
                ->orWhere('invoice_number', 'like', "%{$search}%")
                ->orWhere('notes', 'like', "%{$search}%")
                ->orWhere('method', 'like', "%{$search}%");
            });
        }
        return $query;
    }

    /**
     * Accessor for formatted total price
     */
    public function getFormattedTotalPriceAttribute()
    {
        return 'Rp ' . number_format($this->total_price, 0, ',', '.');
    }

    /**
     * Accessor for formatted unit price
     */
    public function getFormattedUnitPriceAttribute()
    {
        return 'Rp ' . number_format($this->unit_price, 0, ',', '.');
    }

    /**
     * Check if purchase is under warranty
     */
    public function getIsUnderWarrantyAttribute()
    {
        if (!$this->warranty_date) {
            return false;
        }
        return $this->warranty_date->isFuture();
    }

    /**
     * Get warranty status
     */
    public function getWarrantyStatusAttribute()
    {
        if (!$this->warranty_date) {
            return 'No warranty';
        }
        
        if ($this->warranty_date->isFuture()) {
            return 'Under warranty';
        }
        
        return 'Warranty expired';
    }
}