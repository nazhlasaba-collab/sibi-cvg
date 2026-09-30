<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Estatus extends Model
{
    protected $table = 'estatus';
    protected $primaryKey = 'id_estatus';
    public $timestamps = false;

    protected $fillable = ['id_estatus', 'nombre_estatus'];
}