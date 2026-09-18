<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estado extends Model
{
    protected $table = 'estado';
    protected $primaryKey = 'id_estado';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = ['cod_estado', 'nombre_estado', 'id_estado'];

    public function municipios(): HasMany
    {
        return $this->hasMany(Municipio::class, 'idestado', 'id_estado');
    }
}