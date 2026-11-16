<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Municipality;

class Parish extends Model
{
    use HasFactory;

    protected $connection = 'ambiente';

    protected $table = 'parishes';

    protected $fillable = [
        "id",
        "name",
        "cod_parish",
        "municipality_id",
        "status",
        "name_user_created",
        "name_user_updated"
    ];

    public function municipality()
    {
        return $this->belongsTo(Municipality::class);
    }
}
