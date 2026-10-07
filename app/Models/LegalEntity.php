<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalEntity extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'legal_entities';
    public    $timestamps = false;

    protected $fillable = [
        'person_id', 'business_name', 'tax_id', 'tax_id_prefix', 'tax_id_number',
        'representative_name', 'representative_id', 'representative_position',
        'company_phone', 'company_email', 'fiscal_address',
        'incorporation_date', 'commercial_registry', 'volume',
        'user_id', 'is_active',
    ];

    protected $casts = [
        'incorporation_date' => 'date',
        'is_active'          => 'boolean',
    ];

    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id', 'person_id');
    }
}