<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Permission\Traits\HasPermissions;
use App\Models\Company;
use App\Models\User;

class CompanyUser extends Model
{
    use HasFactory;
    use HasRoles;
    use HasPermissions;
    use HasFactory;
    use HasRoles;
    use HasPermissions;

    protected $connection = 'ambiente';

    protected $table = 'company_user';

    protected $fillable = [
        'company_id',
        'user_id',
        'status',
        'name_user_created',
        'name_user_updated',
    ];
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
