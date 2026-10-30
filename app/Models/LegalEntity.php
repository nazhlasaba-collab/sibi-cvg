<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalEntity extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'legal_entities';
    public    $timestamps = false;

    protected $hidden = [
        'applicant_id',
    ];

    protected $appends = [
        'person_id',
    ];

    protected $fillable = [
        'applicant_id',
        'person_id',
        'business_name',
        'cedula',
        'cedula_prefix',
        'representative_name',
        'representative_id',
        'representative_position',
        'company_phone',
        'company_email',
        'fiscal_address',
        'incorporation_date',
        'commercial_registry',
        'volume',
        'user_id',
        'is_active',
    ];

    protected $casts = [
        'incorporation_date' => 'date:Y-m-d',
        'is_active'          => 'boolean',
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

    public function applicant()
    {
        return $this->belongsTo(Applicant::class, 'applicant_id', 'applicant_id');
    }

    /** @deprecated Alias para el front. */
    public function person()
    {
        return $this->applicant();
    }
}
