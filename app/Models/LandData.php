<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandData extends Model
{
    protected $connection = 'sibi';
    protected $table = 'land_data';
    protected $primaryKey = 'inspection_id';
    public $incrementing = false;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'inspection_id',
        'road_service', 'electricity_service', 'water_service',
        'transport_service', 'phone_service',
        'topography', 'current_use',
        'zoning', 'unit_price', 'land_area', 'total_price',
    ];

    protected $casts = [
        'unit_price'  => 'decimal:2',
        'land_area'   => 'decimal:2',
        'total_price' => 'decimal:2',
    ];

    public function inspection()
    {
        return $this->belongsTo(Inspection::class, 'inspection_id', 'id');
    }
}