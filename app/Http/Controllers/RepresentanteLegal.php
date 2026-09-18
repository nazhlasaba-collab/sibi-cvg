<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepresentanteLegal extends Model
{
    protected $table = 'representante_legal';
    protected $primaryKey = 'ci_repre_legal';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'ci_repre_legal',
        'nombre_repre',
        'apellido_repre',
        'tlf_repre',
        'cargo_repre',
        'nacionalidad',
    ];

    public function empresas(): HasMany
    {
        return $this->hasMany(PersonaJuridica::class, 'ci_repre_legal', 'ci_repre_legal');
    }
}