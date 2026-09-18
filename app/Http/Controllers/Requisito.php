<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Requisito extends Model
{
    protected $table = 'requisitos';
    protected $primaryKey = 'id_requisitos';
    public $timestamps = false;

    protected $fillable = ['id_requisitos', 'requisitos', 'tipo_persona', 'indispensable'];
}