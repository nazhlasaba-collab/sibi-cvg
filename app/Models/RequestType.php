<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestType extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'request_types';
    protected $keyType    = 'string';
    public    $incrementing = false;
    public    $timestamps = false;

    protected $fillable = ['id', 'name'];

    public function requests()
    {
        return $this->hasMany(Request::class, 'request_type_id');
    }
}