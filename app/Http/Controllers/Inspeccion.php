<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inspeccion extends Model
{
    protected $table = 'inspeccion';
    protected $primaryKey = 'idinspeccion';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'num_solicitud',
        'fecha_inspec',
        'observaciones',
        'fecha_reginicio',
        'idinspeccion',
        'estatus_ins',
        'id_usuario',
        'fecha_regfin',
    ];

    protected $casts = [
        'fecha_inspec'    => 'date',
        'fecha_reginicio' => 'date',
        'fecha_regfin'    => 'date',
    ];

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class, 'num_solicitud', 'idsolicitud');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(SegUsuario::class, 'id_usuario', 'id_usuario');
    }

    public function parcelas(): HasMany
    {
        return $this->hasMany(InspeccionParcela::class, 'idinspeccion', 'idinspeccion');
    }

    public function linderos(): HasMany
    {
        return $this->hasMany(Lindero::class, 'idinspeccion', 'idinspeccion');
    }

    public function superficie(): HasMany
    {
        return $this->hasMany(Superficie::class, 'idinspeccion', 'idinspeccion');
    }
}