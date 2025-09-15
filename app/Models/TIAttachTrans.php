<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TIAttachTrans extends Model
{
    protected $table = 'ti_attach_trans';
    protected $primaryKey = 'ti_attach_trans_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = [
        'ti_attach_trans_id',
        'transfer_in_id',
        'attachment_id'
    ];

    public function transferIn()
    {
        return $this->belongsTo(TransferIn::class, 'transfer_in_id', 'transfer_in_id');
    }

    public function attachment()
    {
        return $this->belongsTo(Attachment::class, 'attachment_id', 'attachment_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'TI-ATT-';

            $latestTransferIn = static::where('ti_attach_trans_id', 'like', $prefix . '%')
                ->orderBy('ti_attach_trans_id', 'desc')
                ->first();

            if ($latestTransferIn) {
                $lastNumber = (int) substr($latestTransferIn->ti_attach_trans_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->ti_attach_trans_id = $prefix . sprintf('%05d', $nextNumber);
        });
    }
}
