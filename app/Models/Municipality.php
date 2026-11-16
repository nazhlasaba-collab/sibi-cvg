<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\State;
use App\Models\Parish;

class Municipality extends Model
{
    use HasFactory;

    protected $connection = 'ambiente';

    protected $table = 'municipalities';

    protected $fillable = [
        "id",
        "name",
        "cod_municipality",
        "state_id",
        "status",
        "name_user_created",
        "name_user_updated"
    ];

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function parishes()
    {
        return $this->hasMany(Parish::class);
    }
}
