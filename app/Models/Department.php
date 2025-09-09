<?php

// namespace App\Models;

// use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Illuminate\Database\Eloquent\Model;
// use Illuminate\Database\Eloquent\SoftDeletes;

// class Department extends Model
// {
//     use HasFactory, SoftDeletes;

//     protected $fillable = [
//         'name',
//         'description',
//     ];

//     public function employees()
//     {
//         return $this->hasMany(Employee::class, 'id_department');
//     }
// }





namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        // Add any attributes you want to hide from JSON output
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'is_trashed'
    ];

    /**
     * Get the employees for the department.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Get the users for the department (if you have a users table related to departments).
     */
    // public function users(): HasMany
    // {
    //     return $this->hasMany(User::class);
    // }

    /**
     * Scope a query to only include active departments.
     */
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }

    /**
     * Scope a query to search departments by name or description.
     */
    public function scopeSearch($query, $searchTerm)
    {
        return $query->where(function ($q) use ($searchTerm) {
            $q->where('name', 'ILIKE', '%' . $searchTerm . '%')
              ->orWhere('description', 'ILIKE', '%' . $searchTerm . '%');
        });
    }

    /**
     * Get the is_trashed attribute.
     */
    public function getIsTrashedAttribute(): bool
    {
        return !is_null($this->deleted_at);
    }

    /**
     * Get the formatted created date.
     */
    public function getFormattedCreatedAtAttribute(): string
    {
        return $this->created_at?->format('Y-m-d H:i:s') ?? '';
    }

    /**
     * Get the formatted updated date.
     */
    public function getFormattedUpdatedAtAttribute(): string
    {
        return $this->updated_at?->format('Y-m-d H:i:s') ?? '';
    }

    /**
     * Get the formatted deleted date.
     */
    public function getFormattedDeletedAtAttribute(): ?string
    {
        return $this->deleted_at?->format('Y-m-d H:i:s');
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // You can add global scopes or event listeners here
        // For example, automatically log department changes:
        
        static::creating(function ($department) {
            // Log department creation if needed
        });

        static::updating(function ($department) {
            // Log department updates if needed
        });

        static::deleting(function ($department) {
            // Log department soft deletion if needed
        });

        static::restoring(function ($department) {
            // Log department restoration if needed
        });
    }
}