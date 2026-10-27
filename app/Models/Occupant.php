<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Occupant extends Model
{
    protected $connection = 'sibi';
    protected $table = 'occupants';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $hidden = [
        'applicant_id',
    ];

    protected $appends = [
        'person_id',
    ];

    protected $fillable = ['applicant_id', 'person_id', 'benefaction_id'];

    public function getPersonIdAttribute(): ?string
    {
        return $this->attributes['applicant_id'] ?? null;
    }

    public function setPersonIdAttribute(?string $value): void
    {
        if ($value !== null) {
            $this->attributes['applicant_id'] = $value;
        }
    }

    public function applicant()
    {
        return $this->belongsTo(Applicant::class, 'applicant_id', 'applicant_id');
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
}
