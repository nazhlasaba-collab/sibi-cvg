<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Applicant extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'applicants';
    protected $primaryKey = 'applicant_id';
    public    $incrementing = true;
    protected $keyType    = 'int';
    public    $timestamps = false;

    protected $hidden = [
        'applicant_id',
        'applicant_type',
    ];

    protected $appends = [
        'person_id',
        'person_type',
    ];

    protected $fillable = [
        'applicant_id',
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
        'cedula_prefix',
        'cedula',
        'rif_prefix',
        'rif',
        'applicant_type',
        'person_type',
        'application_id',
    ];

    protected $casts = [
        'birth_date' => 'date:Y-m-d',
    ];

    public function getPersonIdAttribute(): ?string
    {
        return isset($this->attributes['applicant_id'])
            ? (string) $this->attributes['applicant_id']
            : null;
    }

    public function setPersonIdAttribute(?string $value): void
    {
        if ($value !== null) {
            $this->attributes['applicant_id'] = $value;
        }
    }

    public function getPersonTypeAttribute(): ?string
    {
        return $this->attributes['applicant_type'] ?? null;
    }

    public function setPersonTypeAttribute(?string $value): void
    {
        if ($value !== null) {
            $this->attributes['applicant_type'] = $value;
        }
    }

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id', 'id');
    }

    public function legalEntity()
    {
        return $this->hasOne(LegalEntity::class, 'applicant_id', 'applicant_id');
    }

    public function familyLinks()
    {
        return $this->hasMany(Adjudicator::class, 'applicant_id', 'applicant_id')
            ->where('is_principal', false);
    }

    public function adjudications()
    {
        return $this->hasMany(Adjudicator::class, 'applicant_id', 'applicant_id');
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
