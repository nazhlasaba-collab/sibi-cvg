<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Municipality;

class State extends Model
{
    use HasFactory;

    protected $connection = 'ambiente';

    protected $table = 'states';

    protected $fillable = [
        "id",
        "name",
        "cod_state",
        "status",
        "name_user_created",
        "name_user_updated"
    ];

    public function municipalities()
    {
        return $this->hasMany(Municipality::class);
    }
}
