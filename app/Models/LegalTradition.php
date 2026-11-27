<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalTradition extends Model
{
    protected $connection = 'sibi';
    protected $table = 'legal_tradition';
    public $timestamps = false;

    protected $fillable = [
        'office',
        'registry_date',
        'registry_number',
        'folios',
        'protocol',
        'volume',
        'quarter',
        'year',
        'registrar',
        'position',
        'city',
        'address',
        'cancellation',
        'is_active',
    ];

    protected $casts = [
        'registry_date' => 'date:Y-m-d',
        'is_active'     => 'boolean',
    ];

    public function sectors()
    {
        return $this->belongsToMany(
            SectorUd::class,
            'legal_tradition_sectors',
            'legal_tradition_id',
            'sector_id'
        );
    }
}
