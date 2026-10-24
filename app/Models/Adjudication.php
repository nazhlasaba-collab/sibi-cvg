<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Adjudication extends Model
{
    public const VENTA_COMUN = 1;
    public const VENTA_A_CONTADO = 2;
    public const NO_APLICA = 3;

    protected $connection = 'sibi';
    protected $table = 'adjudications';
    public $timestamps = false;

    protected $fillable = ['id', 'name'];

    public function applications()
    {
        return $this->hasMany(Application::class, 'adjudication_id');
    }
}