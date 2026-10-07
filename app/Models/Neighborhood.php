<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Neighborhood extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'neighborhoods';

    protected $fillable = ['code', 'name'];
}