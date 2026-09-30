<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Municipio extends Model
{
    protected $table = 'municipio';
    protected $primaryKey = 'id_municipio';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'cod_municipio',
        'nombre_municipio',
        'id_municipio',
        'idestado',
    ];

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'idestado', 'id_estado');
    }

    public function parroquias(): HasMany
    {
        return $this->hasMany(Parroquia::class, 'idmunicipio', 'id_municipio');
    }
}