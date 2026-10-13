<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SectorUd extends Model
{
    protected $connection = 'sibi';
    protected $table = 'sector_uds';
    protected $primaryKey = 'id_sector_ud';
    public $incrementing = false;   // ⚠️ parece ser PK manual, sin autoincrement
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_sector_ud',
        'cod_sector_uds',
        'nombre_sector_uds',
        'idparroquia',
    ];

    /* ============================================================
     |  RELACIONES
     ============================================================ */

    public function parish(): BelongsTo
    {
        return $this->belongsTo(Parish::class, 'idparroquia', 'id');
    }

    public function ctus(): BelongsToMany
    {
        return $this->belongsToMany(
            Ctu::class,
            'uds_ctu',           // pivote
            'id_ud',             // FK de SectorUd en la pivote
            'id_ctu'             // FK de Ctu en la pivote
        );
        // ⚠️ sin ->withTimestamps() porque uds_ctu no tiene created_at/updated_at
    }
}