<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Adjudicator extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'adjudicators';
    public    $timestamps = false;

    protected $fillable = ['request_number', 'person_id'];

    public function request()
    {
        return $this->belongsTo(Request::class, 'request_number', 'request_number');
    }

    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id', 'person_id');
    }
}