<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalTraditionSector extends Model
{
    protected $connection = 'sibi';
    protected $table = 'legal_tradition_sectors';
    public $incrementing = false;
    public $timestamps = false;
    protected $primaryKey = null;

    protected $fillable = ['sector_id', 'legal_tradition_id', 'status'];
}
