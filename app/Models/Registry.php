<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Registry extends Model
{
    protected $connection = 'sibi';
    protected $table = 'registries';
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
    ];

    protected $casts = [
        'registry_date' => 'date:Y-m-d',
    ];

    public function sectors()
    {
        return $this->belongsToMany(
            SectorUd::class,
            'registry_sectors',
            'registry_id',
            'sector_id'
        );
    }
}
