<?php

// namespace App\Models;

// use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Illuminate\Database\Eloquent\Model;
// use Illuminate\Database\Eloquent\SoftDeletes;

// class Employee extends Model
// {
//     use HasFactory, SoftDeletes;

//     protected $fillable = [
//         'nik',
//         'name',
//         'phone',
//         'id_department',
//         'position',
//         'is_active',
//     ];

//     public function department()
//     {
//         return $this->belongsTo(Department::class, 'id_department');
//     }

//     public function user()
//     {
//         return $this->hasOne(User::class, 'id_employee');
//     }
// }





namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     */
    protected $table = 'employees';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'nik',
        'name',
        'phone',
        'id_department',
        'position',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        // Add any sensitive attributes here if needed
    ];

    /**
     * The attributes that should be appended to the model's array form.
     */
    protected $appends = [
        'status_label',
        'is_deleted',
    ];

    /**
     * Define the relationship with Department.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'id_department');
    }

    /**
     * Get the status label for the employee.
     */
    public function getStatusLabelAttribute(): string
    {
        return $this->is_active ? 'Active' : 'Inactive';
    }

    /**
     * Check if the employee is soft deleted.
     */
    public function getIsDeletedAttribute(): bool
    {
        return !is_null($this->deleted_at);
    }

    /**
     * Scope a query to only include active employees.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include inactive employees.
     */
    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    /**
     * Scope a query to search employees by name, NIK, phone, or position.
     */
    public function scopeSearch($query, $search)
    {
        if ($search) {
            return $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%");
            });
        }
        return $query;
    }

    /**
     * Scope a query to filter by department.
     */
    public function scopeByDepartment($query, $departmentId)
    {
        if ($departmentId) {
            return $query->where('id_department', $departmentId);
        }
        return $query;
    }

    /**
     * Boot the model.
     */
    // protected static function boot()
    // {
    //     parent::boot();

    //     // Set default values when creating
    //     static::creating(function ($employee) {
    //         if (!isset($employee->is_active)) {
    //             $employee->is_active = true;
    //         }
    //     });

    //     // Log when employee is soft deleted
    //     static::deleted(function ($employee) {
    //         \Log::info("Employee {$employee->name} (ID: {$employee->id}) was archived");
    //     });

    //     // Log when employee is restored
    //     static::restored(function ($employee) {
    //         \Log::info("Employee {$employee->name} (ID: {$employee->id}) was restored");
    //     });

    //     // Log when employee is permanently deleted
    //     static::forceDeleted(function ($employee) {
    //         \Log::info("Employee {$employee->name} (ID: {$employee->id}) was permanently deleted");
    //     });
    // }
}