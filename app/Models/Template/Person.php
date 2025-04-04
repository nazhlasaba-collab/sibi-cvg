<?php

namespace App\Models\Template;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Person extends Model
{
    use HasFactory;

    protected $table = 'people';

    protected $fillable = [
        "event_id",
        "dni",
        "name",
        "lastname",
        "email",
        "phone",
        "address",
        "birthdate",
        "bloodtype",
        "profession",
        "gender",
        "name_user_created",
        "name_user_updated",
    ];

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }
}
