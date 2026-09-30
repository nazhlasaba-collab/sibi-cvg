<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Solicitud extends Model
{
    protected $table = 'solicitud';
    protected $primaryKey = 'idsolicitud';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'num_solicitud',
        'tipo_regul',
        'forma_adjudica',
        'fecha',
        'observacion_soli',
        'tipo_solicitud',
        'id_ctu',
        'fecha_regfin',
        'fecha_reginicio',
        'id_usuario',
    ];

    protected $casts = [
        'fecha'           => 'date',
        'fecha_reginicio' => 'date',
        'fecha_regfin'    => 'date',
    ];

    // Relaciones

    public function solicitante(): HasOne
    {
        return $this->hasOne(Solicitante::class, 'num_solicitud', 'idsolicitud');
    }

    public function ubicacion(): HasOne
    {
        return $this->hasOne(UbicacionSolicitud::class, 'num_solicitud', 'idsolicitud');
    }

    public function estatusActual(): HasOne
    {
        return $this->hasOne(EstatusSolicitud::class, 'num_solicitud', 'idsolicitud')
                    ->latest('fecha');
    }

    public function historialEstatus(): HasMany
    {
        return $this->hasMany(EstatusSolicitud::class, 'num_solicitud', 'idsolicitud')
                    ->orderByDesc('fecha');
    }

    public function requisitos(): HasMany
    {
        return $this->hasMany(RequisitoSol::class, 'num_solicitud', 'idsolicitud');
    }

    public function inspecciones(): HasMany
    {
        return $this->hasMany(Inspeccion::class, 'num_solicitud', 'idsolicitud');
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class, 'num_solicitud', 'idsolicitud');
    }

    public function ctu(): BelongsTo
    {
        return $this->belongsTo(Ctu::class, 'id_ctu', 'id_ctu');
    }
}