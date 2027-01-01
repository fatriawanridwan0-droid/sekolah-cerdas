<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $hidden = ['password_hash'];

    protected $fillable = [
        'identifier', 'full_name', 'email', 'password_hash', 'role',
        'class_id', 'is_active', 'must_change_password', 'avatar_path',
    ];

    // Kolom password pada skema lama adalah password_hash (bcrypt dari Node).
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['assigned_by', 'assigned_at', 'expires_at']);
    }

    public function professions(): BelongsToMany
    {
        return $this->belongsToMany(Profession::class, 'user_professions')
            ->withPivot(['started_at', 'ended_at', 'is_active']);
    }

    public function accountTypes(): BelongsToMany
    {
        return $this->belongsToMany(AccountType::class, 'user_account_types')
            ->withPivot('is_primary');
    }

    public function libraryLoans(): HasMany
    {
        return $this->hasMany(LibraryLoan::class, 'student_user_id');
    }
}
