<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Occupant extends Model
{
    protected $connection = 'sibi';
    protected $table = 'occupants';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = ['person_id', 'benefaction_id'];

    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id', 'person_id');
    }

    public function benefaction()
    {
        return $this->belongsTo(Benefaction::class, 'benefaction_id', 'id');
    }
}