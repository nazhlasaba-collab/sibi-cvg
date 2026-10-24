<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegularizationType extends Model
{
    public const COMERCIAL = 1;
    public const RESIDENCIAL = 2;

    protected $connection = 'sibi';
    protected $table = 'regularization_types';
    public $timestamps = false;

    protected $fillable = ['id', 'name'];

    public function applications()
    {
        return $this->hasMany(Application::class, 'regularization_type_id');
    }
}