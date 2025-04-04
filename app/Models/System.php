<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Suite;

class System extends Model
{
    use HasFactory;

    protected $connection = 'ambiente';

    protected $table = 'systems';

    protected $fillable = [
        'suite_id',
        'name',
        'server_system',
        'location_system',
        'server_db',
        'location_db',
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

    public function suite()
    {
        return $this->belongsTo(Suite::class);
    }

    public function companies()
    {
        return $this->belongsToMany(Company::class)->withPivot('status', 'name_user_created', 'name_user_updated')->orderBy('name', 'asc');
    }

    public function company_systems()
    {
        return $this->hasMany(CompanySystem::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class)->withPivot('status', 'name_user_created', 'name_user_updated')->orderBy('fullname', 'asc');
    }

    public function system_users()
    {
        return $this->hasMany(SystemUser::class);
    }
}
