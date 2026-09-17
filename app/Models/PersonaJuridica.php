<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersonaJuridica extends Model
{
    protected $connection = 'pgsql';
    protected $table      = 'persona_juridica';
    protected $primaryKey = 'rif_solicitante';
    public    $incrementing = false;
    protected $keyType    = 'string';
    public    $timestamps = false;

    protected $fillable = [
        'rif_solicitante', 'nombre_empresa', 'direccion_fiscal',
        'telefono', 'razon_social', 'tipo_empresa', 'ci_repre_legal',
    ];

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'rif_solicitante', 'ci_persona');
    }
}