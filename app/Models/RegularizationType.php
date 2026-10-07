<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegularizationType extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'regularization_types';
    public    $timestamps = false;

    protected $fillable = ['name'];

    public function requests()
    {
        return $this->hasMany(Request::class, 'regularization_type_id');
    }
}