<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ctu extends Model
{
    protected $table = 'ctu';
    protected $primaryKey = 'id_ctu';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_ctu',
        'cod_asocia',
        'nombre',
        'nom_represen',
        'ced_represen',
        'cargo',
        'telefono',
        'areacompro',
        'montoreser',
        'inicial',
        'descuento',
        'nro_cuotas',
        'nro_inscri',
        'protocolo',
        'oficina',
        'anio',
        'fechap',
        'nrop',
        'trimestre',
    ];

    protected $casts = [
        'fechap' => 'date',
    ];

    public function solicitudes(): HasMany
    {
        return $this->hasMany(Solicitud::class, 'id_ctu', 'id_ctu');
    }
}