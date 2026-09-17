<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersonaNatural extends Model
{
    protected $connection = 'pgsql';
    protected $table      = 'persona_natural';
    protected $primaryKey = 'ci_solicitante';
    public    $incrementing = false;
    protected $keyType    = 'string';
    public    $timestamps = false;

    protected $fillable = [
        'ci_solicitante', 'nombre', 'apellido','estado_civil',
        'direccion', 'otra_direccion', 'nacionalidad', 'profesion','telefono','sexo',
        'fecha_nac','id_usuario','rif_nac','rif_solicitante'
    ];

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'ci_solicitante', 'ci_persona');
    }
}