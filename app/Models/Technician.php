<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Technician extends Model
{
    protected $connection = 'sibi';
    protected $table = 'technicians';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'user_id',
        'name', 'agency', 'status',
        'name_user_created', 'name_user_updated',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function operationalData()
    {
        return $this->hasMany(OperationalData::class, 'technician_id', 'id');
    }
}