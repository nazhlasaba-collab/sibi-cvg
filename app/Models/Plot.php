<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plot extends Model
{
    protected $connection = 'sibi';
    protected $table = 'plots';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'cadastral_code_id',
        'plot_type',
        'house_number',
        'urban_zone',
        'street',
    ];

    public function cadastralCode()
    {
        return $this->belongsTo(CadastralCode::class, 'cadastral_code_id', 'id');
    }
}
