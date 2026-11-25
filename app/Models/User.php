<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\System;
use App\Models\SystemUser;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use HasRoles;

    protected $connection = 'ambiente';

    protected $table = 'users';

    protected $fillable = [
        'fullname',
        'name',
        'first_name',
        'last_name',
        'cedula_prefix',
        'cedula',
        'description',
        'email',
        'password',
        'status',
        'name_user_created',
        'name_user_updated',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'roles'
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function setNameAttribute($value)
    {
        $this->attributes['name'] = strtolower($value);
    }

    public function setEmailAttribute($value)
    {
        $this->attributes['email'] = strtolower($value);
    }

    public function setFullnameAttribute($value)
    {
        $this->attributes['fullname'] = strtolower($value);
    }

    public function getFullnameAttribute($value)
    {
        return ucwords($value);
    }

    public function companies()
    {
        return $this->belongsToMany(Company::class)->withPivot('status', 'name_user_created', 'name_user_updated');
    }

    public function company_users()
    {
        return $this->hasMany(CompanyUser::class);
    }

    public function systems()
    {
        return $this->belongsToMany(System::class)->withPivot('status', 'name_user_created', 'name_user_updated');
    }

    public function system_users()
    {
        return $this->hasMany(SystemUser::class);
    }
}
