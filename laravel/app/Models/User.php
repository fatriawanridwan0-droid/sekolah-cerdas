<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $hidden = ['password_hash'];

    protected $fillable = [
        'identifier', 'full_name', 'email', 'password_hash', 'role',
        'class_id', 'is_active', 'must_change_password',
    ];

    // Kolom password pada skema lama adalah password_hash (bcrypt dari Node).
    public function getAuthPassword()
    {
        return $this->password_hash;
    }
}
