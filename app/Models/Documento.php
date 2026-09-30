<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Documento extends Model
{
    protected $table = 'documentos';
    protected $primaryKey = 'id_documento';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_documento',
        'num_solicitud',
        'id_formato',
        'documento',
        'visado_por',
        'enviado_notaria',
        'fecha_visado',
        'fecha_enviado_notaria',
        'fecha_revision',
        'observaciones',
        'id_usuario_doc',
        'fecha_gen_documento',
        'hora_gen_documento',
        'id_usuario_visado',
        'id_usuario_notariado',
        'protocolizado',
    ];

    protected $casts = [
        'fecha_visado'           => 'date',
        'fecha_enviado_notaria'  => 'date',
        'fecha_revision'         => 'date',
        'fecha_gen_documento'    => 'date',
    ];

    // Relación con la solicitud
    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class, 'num_solicitud', 'idsolicitud');
    }
}