<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Attachment extends Model
{
    protected $primaryKey = 'attachment_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'attachment_id',
        'attachment_name',
        'attachment_path',
        'attachment_url',
    ];

    public function dirAttachTrans(): HasOne
    {
        return $this->hasOne(DirAttachTrans::class, 'attachment_id', 'attachment_id');
    }
}
