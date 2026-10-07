<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sector extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'sectors';

    protected $fillable = ['code', 'name', 'parish_id'];

    public function parish()
    {
        return $this->belongsTo(Parish::class, 'parish_id');
    }
}