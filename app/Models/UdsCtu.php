<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UdsCtu extends Model
{
    protected $connection = 'sibi';
    protected $table = 'ctu_sectors';

    public $incrementing = false;
    public $timestamps = true;
    protected $primaryKey = null;

    protected $fillable = ['sector_id', 'ctu_id', 'status'];
}