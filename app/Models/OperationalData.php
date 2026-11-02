<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperationalData extends Model
{
    protected $connection = 'sibi';
    protected $table = 'operational_data';
    protected $primaryKey = 'inspection_id';
    public $incrementing = false;
    protected $keyType = 'int';
    public $timestamps = true;

    protected $fillable = [
        'inspection_id',
        'technician_id',
        'technician_name',
        'coordinator_id',
        'coordinator_name',
        'committee_number',
        'reviewed_by',
        'occupant_full_name',
        'occupant_id_number',
    ];

    public function inspection()
    {
        return $this->belongsTo(Inspection::class, 'inspection_id', 'id');
    }

    public function technician()
    {
        return $this->belongsTo(Technician::class, 'technician_id', 'id');
    }

    public function coordinator()
    {
        return $this->belongsTo(Coordinator::class, 'coordinator_id', 'id');
    }
}