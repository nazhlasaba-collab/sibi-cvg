<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EstatusSolicitud extends Model
{
    protected $table = 'estatus_solicitud';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'num_solicitud', 'id_estatus', 'fecha', 'observacion',
    ];

    protected $casts = [
        'fecha' => 'date',
    ];

    public function estatus(): BelongsTo
    {
        return $this->belongsTo(Estatus::class, 'id_estatus', 'id_estatus');
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class, 'num_solicitud', 'idsolicitud');
    }
}