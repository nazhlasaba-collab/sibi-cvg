<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Documentation extends Model
{
    protected $connection = 'sibi';
    protected $table = 'documentations';
    public $timestamps = false;

    protected $fillable = [
        'application_id',
        'format_id',
        'document',
        'reviewed_by',
        'sent_to_notary',
        'review_date',
        'sent_to_notary_date',
        'revision_date',
        'observations',
        'created_by_user_id',
        'generation_date',
        'generation_time',
        'reviewed_by_user_id',
        'notarized_by_user_id',
        'is_notarized',
        'pdf_path',
    ];

    protected $casts = [
        'review_date'          => 'date:Y-m-d',
        'sent_to_notary_date'  => 'date:Y-m-d',
        'revision_date'        => 'date:Y-m-d',
        'generation_date'      => 'date:Y-m-d',
    ];

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id', 'id');
    }

    public function format()
    {
        return $this->belongsTo(DocumentFormat::class, 'format_id', 'format_id');
    }

    public function protocolization()
    {
        return $this->hasOne(Protocolization::class, 'id', 'id');
    }
}