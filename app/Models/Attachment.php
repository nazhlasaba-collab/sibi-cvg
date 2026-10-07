<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    protected $connection = 'ambiente';
    protected $table      = 'attachments';

    protected $fillable = [
        'url', 'file_name', 'file_extension', 'real_name',
        'attachmentable_id', 'attachmentable_type',
    ];

    public function attachmentable()
    {
        return $this->morphTo();
    }
}