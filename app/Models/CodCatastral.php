<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CodCatastral extends Model
{
    protected $table = 'cod_catastral';
    protected $primaryKey = 'id_cod_catastral';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'amb', 'manz', 'par', 'sbp', 'niv', 'und',
        'sector_ud', 'barrio_id',
    ];
}