<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequisitoSol extends Model
{
    protected $table = 'requisitos_sol';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id_requisitos',
        'num_solicitud',
        'id_usuario',
    ];

    /* =========================
     |  Relaciones
     ========================= */

    public function requisito(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Requisito::class, 'id_requisitos', 'id_requisitos');
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Solicitud::class, 'num_solicitud', 'idsolicitud');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(\App\Models\SegUsuario::class, 'id_usuario', 'id_usuario');
    }
}