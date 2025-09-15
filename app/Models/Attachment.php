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

    public function transferOutAttachTrans()
    {
        return $this->hasOne(TOAttachTrans::class, 'attachment_id', 'attachment_id');
    }

    public function transferInAttachTrans()
    {
        return $this->hasOne(TIAttachTrans::class, 'attachment_id', 'attachment_id');
    }

    public function GRPOAttachTrans()
    {
        return $this->hasOne(GRPOAttachTrans::class, 'attachment_id', 'attachment_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'ATT-';
            $date = now()->format('Ymd');

            $latestAttachment = static::where('attachment_id', 'like', $prefix . '%')
                ->orderBy('attachment_id', 'desc')
                ->first();

            if ($latestAttachment) {
                $lastNumber = (int) substr($latestAttachment->attachment_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->attachment_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
