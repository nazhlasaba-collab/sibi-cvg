<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationType extends Model
{
    public const URBAN = 1;
    public const RURAL = 2;

    protected $connection = 'sibi';
    protected $table = 'application_types';
    public $timestamps = false;

    protected $fillable = ['id', 'name'];

    public function applications()
    {
        return $this->hasMany(Application::class, 'application_type_id');
    }
}
