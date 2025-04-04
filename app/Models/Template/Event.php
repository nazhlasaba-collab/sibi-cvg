<?php

namespace App\Models\Template;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $table = 'events';

    protected $fillable = [
        "name",
        "description",
        "date_init",
        "date_end",
        "hour_init",
        "hour_end",
        "reg_date_init",
        "reg_date_end",
        "reg_hour_init",
        "reg_hour_end",
        "status",
        "principal",
        "name_user_created",
        "name_user_updated",
    ];

    public function people()
    {
        return $this->hasMany(Person::class, 'event_id');
    }
}
