<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coordinator extends Model
{
    protected $connection = 'sibi';
    protected $table = 'coordinators';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'name', 'status',
        'name_user_created', 'name_user_updated',
    ];

    public function operationalData()
    {
        return $this->hasMany(OperationalData::class, 'coordinator_id', 'id');
    }
}