<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SectorUd extends Model
{
    protected $connection = 'ambiente';
    protected $table = 'sectors';
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'code',
        'cod_sector',
        'name',
        'parish_id',
        'status',
        'name_user_created',
        'name_user_updated',
    ];

    /* ============================================================
     |  RELACIONES
     ============================================================ */

    public function parish(): BelongsTo
    {
        return $this->belongsTo(Parish::class, 'parish_id', 'id');
    }
}