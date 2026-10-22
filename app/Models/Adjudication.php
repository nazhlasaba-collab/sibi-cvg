<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Adjudication extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'adjudications';
    protected $keyType    = 'string';
    public    $incrementing = false;
    public    $timestamps = false;

    protected $fillable = ['id', 'name'];

    public function requests()
    {
        return $this->hasMany(Application::class, 'adjudication_id');
    }
}