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

    protected $fillable = [
        'applicant_id',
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

    public function applicant()
    {
        return $this->belongsTo(Applicant::class, 'applicant_id', 'id');
    }

    /** @deprecated Alias para el front. */
    public function person()
    {
        return $this->applicant();
    }
}
