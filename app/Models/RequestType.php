<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestType extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'application_types';
    protected $keyType    = 'string';
    public    $incrementing = false;
    public    $timestamps = false;

    protected $fillable = ['id', 'name'];

    public function requests()
    {
        return $this->hasMany(Application::class, 'application_type_id');
    }
}