<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ItemStatus extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'color',
    ];

    /**
     * Badge variant mapping
     */
    public static function badgeVariants(): array
    {
        return [
            1 => 'badge-success',    // Good
            2 => 'badge-warning',    // Poor
            3 => 'badge-danger',     // Damaged
            4 => 'badge-danger',     // Broken
            5 => 'badge-info',       // Under Repair
            6 => 'badge-secondary',  // Quarantine
            7 => 'badge-dark',       // Disposed
        ];
    }

    /**
     * Accessor for badge variant
     */
    public function getBadgeVariantAttribute(): string
    {
        return self::badgeVariants()[$this->id] ?? 'badge-default';
    }
}
