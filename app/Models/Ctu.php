<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ctu extends Model
{
    protected $connection = 'sibi';
    protected $table = 'ctus';
    public $timestamps = false;

    protected $fillable = [
        'partner_code', 'name', 'representative_name', 'representative_id_prefix', 'representative_id',
        'position', 'phone', 'purchase_area', 'reserve_amount', 'initial_payment',
        'discount', 'installment_count', 'registration_number', 'protocol',
        'office', 'year', 'registration_date', 'registration_order', 'quarter',
        'status',
    ];

    protected $appends = [
        'reverse_amount',
    ];

    protected $casts = [
        'registration_date' => 'date:Y-m-d',
    ];

    public function getReverseAmountAttribute(): mixed
    {
        return $this->attributes['reserve_amount'] ?? null;
    }
}