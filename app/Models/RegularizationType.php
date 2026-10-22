<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegularizationType extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'regularization_types';
    protected $keyType    = 'string';
    public    $incrementing = false;
    public    $timestamps = false;

    protected $fillable = ['id', 'name'];

    public function requests()
    {
        return $this->hasMany(Application::class, 'regularization_type_id');
    }
}