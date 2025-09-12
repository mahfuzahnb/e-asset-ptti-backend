<?php

// namespace App\Models;

// use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Illuminate\Foundation\Auth\User as Authenticatable;
// use Illuminate\Notifications\Notifiable;
// use Illuminate\Database\Eloquent\SoftDeletes;

// class User extends Authenticatable
// {
//     use HasFactory, Notifiable, SoftDeletes;

//     protected $fillable = [
//         'id_employee',
//         'username',
//         'email',
//         'password',
//         'role',
//         'last_login',
//         'is_active',
//     ];

//     protected $hidden = [
//         'password',
//     ];

//     protected function casts(): array
//     {
//         return [
//             'last_login' => 'datetime',
//             'is_active' => 'boolean',
//             'password' => 'hashed',
//         ];
//     }

//     public function employee()
//     {
//         return $this->belongsTo(Employee::class, 'id_employee');
//     }
// }





namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $table = 'users';

    protected $fillable = [
        'id_employee',
        'username',
        'email',
        'password',
        'role',
        'last_login',
        'is_active',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'last_login' => 'datetime',
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    protected $dates = ['deleted_at'];

    protected $appends = [
        'status_label',
        'is_deleted',
    ];

    /** Relations */
    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /** Accessors */
    public function getStatusLabelAttribute(): string
    {
        return $this->is_active ? 'Active' : 'Inactive';
    }

    public function getIsDeletedAttribute(): bool
    {
        return $this->trashed();
    }

    /** Scopes */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    public function scopeByRole($query, $role)
    {
        return $query->where('role', $role);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('username', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhereHas('employee', function ($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%");
                });
        });
    }
}
