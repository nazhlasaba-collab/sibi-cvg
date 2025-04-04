<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanySystem extends Model
{
    use HasFactory;

    protected $connection = 'ambiente';

    protected $table = 'company_system';

    protected $fillable = [
        'company_id',
        'system_id',
        'status',
        'name_user_created',
        'name_user_updated',
    ];
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function system()
    {
        return $this->belongsTo(System::class, 'system_id');
    }
}
