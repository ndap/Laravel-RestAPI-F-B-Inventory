<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DirAttachTrans extends Model
{
    protected $primaryKey = 'dir_attach_trans_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'dir_attach_trans_id',
        'direct_purchase_id',
        'attachment_id'
    ];

    public function directPurchase(): BelongsTo
    {
        return $this->belongsTo(DirectPurchase::class, 'direct_purchase_id', 'direct_purchase_id');
    }

    public function attachment(): BelongsTo
    {
        return $this->belongsTo(Attachment::class, 'attachment_id', 'attachment_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'DIR-ATT-';
            $date = now()->format('Ymd');

            $latestAttachment = static::where('dir_attach_trans_id', 'like', $prefix . '%')
                ->orderBy('dir_attach_trans_id', 'desc')
                ->first();

            if ($latestAttachment) {
                $lastNumber = (int) substr($latestAttachment->dir_attach_trans_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->dir_attach_trans_id = $prefix . sprintf('%05d', $nextNumber);
        });
    }
}
