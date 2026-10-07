<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Person extends Model
{
    protected $connection = 'sibi';      
    protected $table      = 'people';
    protected $primaryKey = 'person_id';
    public    $incrementing = false;
    protected $keyType    = 'string';
    public    $timestamps = false;       

    protected $fillable = [
        'person_id',
        'first_name',
        'last_name',
        'marital_status',
        'address',
        'alternate_address',
        'nationality',
        'occupation',
        'phone',
        'gender',
        'birth_date',
        'user_id',
        'tax_id_prefix',
        'tax_id',
        'person_type',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    /* ============================
     *  Relaciones
     * ============================ */
    public function requests()
    {
        return $this->hasMany(Request::class, 'person_id', 'person_id');
    }

    public function legalEntity()
    {
        return $this->hasOne(LegalEntity::class, 'person_id', 'person_id');
    }

    public function familiesAsPerson()
    {
        return $this->hasMany(Family::class, 'person_id', 'person_id');
    }

    public function familiesAsFamily()
    {
        return $this->hasMany(Family::class, 'family_person_id', 'person_id');
    }

    public function adjudications()
    {
        return $this->hasMany(Adjudicator::class, 'person_id', 'person_id');
    }

    /* ============================
     *  Accessors
     * ============================ */
    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}