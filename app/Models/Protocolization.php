<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Protocolization extends Model
{
    protected $connection = 'sibi';
    protected $table = 'protocolizations';
    protected $primaryKey = 'protocolization_id';
    public $timestamps = false;

    protected $fillable = [
        'id', // Aquí guardaremos el ID de la tabla documentations
        'date',
        'registration_number',
        'volume',
        'protocol',
        'registry_entry',
        'registered',
        'folio',
        'quarter',
        'year',
        'municipality',
        'office',
        'protocolized_by_user_id'
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
    ];

    public function documentation()
    {
        return $this->belongsTo(Documentation::class, 'id', 'id');
    }
}