<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UbicacionSolicitud extends Model
{
    protected $table = 'ubicasolicitud';
    protected $primaryKey = 'num_solicitud';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'num_solicitud', 'cod_sector', 'manz', 'parcela',
        'sector', 'desc_direccion', 'tipo_parcela',
    ];

    public function sectorUd(): BelongsTo
    {
        return $this->belongsTo(SectorUd::class, 'cod_sector', 'id_sector_ud');
    }

    public function codCatastrales(): HasMany
    {
        return $this->hasMany(CodCatastral::class, 'sector_ud', 'cod_sector');
    }
}