<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SegUsuario extends Model
{
    protected $table = 'seg_usuarios';
    protected $primaryKey = 'id_usuario';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_usuario',
        'nomlogin',
        'cedula',
        'nombre',
        'apellido',
        'clave',
        'descripcion',
    ];

    protected $hidden = ['clave'];

    public function solicitudes(): HasMany
    {
        return $this->hasMany(Solicitud::class, 'id_usuario', 'id_usuario');
    }

    public function inspecciones(): HasMany
    {
        return $this->hasMany(Inspeccion::class, 'id_usuario', 'id_usuario');
    }

    public function tecnicos(): HasMany
    {
        return $this->hasMany(Tecnico::class, 'id_usuario', 'id_usuario');
    }

    public function requisitosSol(): HasMany
    {
        return $this->hasMany(RequisitoSol::class, 'id_usuario', 'id_usuario');
    }
}