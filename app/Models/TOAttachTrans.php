<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TOAttachTrans extends Model
{
    protected $table = 'to_attach_trans';
    protected $primaryKey = 'to_attach_trans_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = [
        'to_attach_trans_id',
        'transfer_out_id',
        'attachment_id'
    ];

    public function transferOut()
    {
        return $this->belongsTo(TransferOut::class, 'transfer_out_id', 'transfer_out_id');
    }

    public function attachment()
    {
        return $this->belongsTo(Attachment::class, 'attachment_id', 'attachment_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'TO-ATT-';

            $latestTransferOut = static::where('to_attach_trans_id', 'like', $prefix . '%')
                ->orderBy('to_attach_trans_id', 'desc')
                ->first();

            if ($latestTransferOut) {
                $lastNumber = (int) substr($latestTransferOut->to_attach_trans_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->to_attach_trans_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
