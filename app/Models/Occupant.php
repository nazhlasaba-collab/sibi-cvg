<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Occupant extends Model
{
    protected $connection = 'sibi';
    protected $table = 'occupants';
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $hidden = [
        'applicant_id',
    ];

    protected $fillable = ['applicant_id', 'benefaction_id', 'improvement_id'];

    public function applicant()
    {
        return $this->belongsTo(Applicant::class, 'applicant_id', 'id');
    }

    /** @deprecated Alias para el front. */
    public function person()
    {
        return $this->applicant();
    }

    public function benefaction()
    {
        return $this->belongsTo(Benefaction::class, 'benefaction_id', 'id');
    }

    public function improvement()
    {
        return $this->belongsTo(Improvement::class, 'improvement_id', 'id');
    }
}
