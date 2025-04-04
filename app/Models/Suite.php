<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\System;

class Suite extends Model
{
    use HasFactory;

    protected $connection = 'ambiente';

    protected $table = 'suites';

    protected $fillable = [
        'name',
        'status',
        'description',
        'name_user_created',
        'name_user_updated',
    ];

    public function systems()
    {
        return $this->hasMany(System::class)->orderBy('name', 'asc');
    }
}
