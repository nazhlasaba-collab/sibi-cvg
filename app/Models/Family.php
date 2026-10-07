<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Family extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'families';
    public    $timestamps = false;

    protected $fillable = ['request_number', 'person_id', 'family_person_id', 'relationship_id'];

    public function request()
    {
        return $this->belongsTo(Request::class, 'request_number', 'request_number');
    }

    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id', 'person_id');
    }

    public function familyPerson()
    {
        return $this->belongsTo(Person::class, 'family_person_id', 'person_id');
    }

    public function relationship()
    {
        return $this->belongsTo(Relationship::class, 'relationship_id');
    }
}