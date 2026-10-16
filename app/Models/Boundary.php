<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Boundary extends Model
{
    protected $connection = 'sibi';
    protected $table = 'boundaries';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'inspection_id',
        'boundary_type',
        'north', 'south', 'east', 'west',
        'sketch_path',
    ];

    public function inspection()
    {
        return $this->belongsTo(Inspection::class, 'inspection_id', 'id');
    }

    public function boundaryTypeLabel(): string
    {
        return match ($this->boundary_type) {
            'F'  => 'Franco',
            'NF' => 'No Franco',
            default => '—',
        };
    }
}