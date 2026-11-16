<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrySector extends Model
{
    protected $connection = 'sibi';
    protected $table = 'registry_sectors';
    public $incrementing = false;
    public $timestamps = false;
    protected $primaryKey = null;

    protected $fillable = ['sector_id', 'registry_id', 'status'];
}
