<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Solicitante extends Model
{
    protected $table = 'solicitante';
    protected $primaryKey = 'num_solicitud';
    public $incrementing = false;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = ['num_solicitud', 'ci_solicitante'];

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class, 'num_solicitud', 'idsolicitud');
    }

    public function personaNatural(): BelongsTo
    {
        return $this->belongsTo(PersonaNatural::class, 'ci_solicitante', 'ci_solicitante');
    }

    public function personaJuridica(): BelongsTo
    {
        return $this->belongsTo(PersonaJuridica::class, 'ci_solicitante', 'rif_solicitante');
    }

    /**
     * Devuelve la persona según el tipo de solicitante.
     */
    public function persona()
    {
        return $this->personaNatural ?? $this->personaJuridica;
    }
}