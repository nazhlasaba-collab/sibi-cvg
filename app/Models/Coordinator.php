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
        'user_id',
        'name', 'status',
        'name_user_created', 'name_user_updated',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function operationalData()
    {
        return $this->hasMany(OperationalData::class, 'coordinator_id', 'id');
    }
}