<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Parroquia extends Model
{
    protected $table = 'parroquia';
    protected $primaryKey = 'idparroquia';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'cod_parroquia',
        'idparroquia',
        'nombre_parroquia',
        'idmunicipio',
    ];

    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class, 'idmunicipio', 'id_municipio');
    }

    public function sectores(): HasMany
    {
        return $this->hasMany(SectorUd::class, 'idparroquia', 'idparroquia');
    }
}