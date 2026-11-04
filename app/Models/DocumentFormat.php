<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentFormat extends Model
{
    protected $connection = 'sibi';
    protected $table = 'document_formats';
    protected $primaryKey = 'format_id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'format_id',
        'paragraph',
        'start_date',
        'format_type',
        'status',
        'update_date',
        'form',
    ];

    protected $casts = [
        'start_date'  => 'date:Y-m-d',
        'update_date' => 'date:Y-m-d',
    ];

    public function authorities()
    {
        return $this->belongsToMany(
            Authority::class,
            'format_authorities',
            'format_id',
            'authority_id'
        );
    }
}
