<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UdsCtu extends Model
{
    protected $connection = 'sibi';
    protected $table = 'uds_ctu';

    public $incrementing = false;
    public $timestamps = false;
    protected $primaryKey = null;   // PK compuesta → null

    protected $fillable = ['id_ud', 'id_ctu'];
}