<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SectorUd extends Model
{
    protected $connection = 'sibi';
    protected $table = 'sector_uds';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'code',
        'name',
        'parish_id',
    ];

    /* ============================================================
     |  RELACIONES
     ============================================================ */

    public function parish(): BelongsTo
    {
        return $this->belongsTo(Parish::class, 'parish_id', 'id');
    }

    public function ctus(): BelongsToMany
    {
        return $this->belongsToMany(
            Ctu::class,
            'ctu_sectors',
            'sector_id',
            'ctu_id'
        )->withTimestamps();
    }
}