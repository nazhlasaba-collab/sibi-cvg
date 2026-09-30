<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SectorUd extends Model
{
    protected $table = 'sector_uds';
    protected $primaryKey = 'id_sector_ud';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'cod_sector_uds',
        'nombre_sector_uds',
        'idparroquia',
        'id_sector_ud',
    ];

    public function parroquia(): BelongsTo
    {
        return $this->belongsTo(Parroquia::class, 'idparroquia', 'idparroquia');
    }

    public function ubicaciones(): HasMany
    {
        return $this->hasMany(UbicacionSolicitud::class, 'cod_sector', 'id_sector_ud');
    }

    public function barrios(): HasMany
    {
        return $this->hasMany(CodBarrio::class, 'idsectorud', 'id_sector_ud');
    }
}