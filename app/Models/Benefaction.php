<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Benefaction extends Model
{
    protected $connection = 'sibi';
    protected $table = 'benefactions';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'inspection_id',
        'occupant_id',
        'occupant_occupation',
        'owner_address',
        'description',
        'occupation_type',
        'owner_first_name', 'owner_last_name',
        'owner_id_type', 'owner_id_number',
        'registry_number', 'registry_date',
        'registry_volume', 'registry_circuit',
        'benefaction_description',
    ];

    protected $casts = [
        'registry_date' => 'date:Y-m-d',
    ];

    public function inspection()
    {
        return $this->belongsTo(Inspection::class, 'inspection_id', 'id');
    }

    public function occupants()
    {
        return $this->hasMany(Occupant::class, 'benefaction_id', 'id');
    }
}