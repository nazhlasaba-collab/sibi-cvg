<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Family extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'families';
    public    $timestamps = false;

    protected $fillable = [
        'request_number',
        'person_id',        // ← el FAMILIAR (de people)
        'relationship_id',
    ];

    /**
     * La solicitud a la que pertenece este familiar.
     */
    public function request()
    {
        return $this->belongsTo(Request::class, 'request_number', 'request_number');
    }

    /**
     * El familiar (persona traída de `people`).
     */
    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id', 'person_id');
    }

    /**
     * El parentesco con el solicitante.
     */
    public function relationship()
    {
        return $this->belongsTo(Relationship::class, 'relationship_id');
    }

    /**
     * El solicitante principal de esta solicitud
     * (a quien se refiere el parentesco).
     */
    public function applicant()
    {
        return $this->hasOneThrough(
            Person::class,      // modelo destino
            Request::class,     // modelo intermedio
            'request_number',   // FK en requests → families
            'request_number',   // FK en people → requests
            'request_number',   // FK local en families
            'request_number'    // FK en requests
        );
    }
}