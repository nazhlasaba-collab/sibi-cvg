<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Company extends Model
{
    use HasFactory;

    protected $connection = 'ambiente';

    protected $table = 'companies';

    protected $fillable = [
        'name',
        'rif',
        'email',
        'status',
        'name_user_created',
        'name_user_updated',
    ];

    public function setNameAttribute($value)
    {
        $this->attributes['name'] = strtoupper($value);
    }

    public function getNameAttribute($value)
    {
        return ucwords($value);
    }

    public function systems()
    {
        return $this->belongsToMany(System::class)->withPivot('status', 'name_user_created', 'name_user_updated')->orderBy('name', 'asc');
    }

    public function company_systems()
    {
        return $this->hasMany(CompanySystem::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class)->withPivot('status', 'name_user_created', 'name_user_updated')->orderBy('fullname', 'asc');
    }

    public function company_users()
    {
        return $this->hasMany(CompanyUser::class);
    }
}
