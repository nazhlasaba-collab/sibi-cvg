<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Persona extends Model
{
    protected $connection = 'pgsql';
    protected $table      = 'persona';
    protected $primaryKey = 'ci_persona';
    public    $incrementing = false;
    protected $keyType    = 'string';
    public    $timestamps = false;

    protected $fillable = ['ci_persona', 'tipo_persona'];

    public function natural()
    {
        return $this->hasOne(PersonaNatural::class, 'ci_solicitante', 'ci_persona');
    }

    public function juridica()
    {
        return $this->hasOne(PersonaJuridica::class, 'rif_solicitante', 'ci_persona');
    }
}