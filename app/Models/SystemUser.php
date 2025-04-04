<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Permission\Traits\HasPermissions;
use Laravel\Sanctum\HasApiTokens;
use App\Models\System;
use App\Models\User;

class SystemUser extends Model
{
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use HasPermissions;
    protected $connection = 'ambiente';

    protected $table = 'system_user';

    protected $fillable = [
        'system_id',
        'user_id',
        'status',
        'name_user_created',
        'name_user_updated',
    ];

    public function system()
    {
        return $this->belongsTo(System::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
