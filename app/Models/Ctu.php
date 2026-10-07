<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ctu extends Model
{
    protected $connection = 'sibi';
    protected $table      = 'ctus';
    public    $timestamps = false;

    protected $fillable = [
        'partner_code', 'name', 'representative_name', 'representative_id',
        'position', 'phone', 'purchase_area', 'reserve_amount', 'initial_payment',
        'discount', 'installment_count', 'registration_number', 'protocol',
        'office', 'year', 'registration_date', 'registration_order', 'quarter',
    ];

    protected $casts = [
        'registration_date' => 'date',
    ];

    public function requests()
    {
        return $this->hasMany(Request::class, 'ctu_id');
    }
}