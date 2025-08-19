<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransferOutDetail extends Model
{
    protected $table = 'transfer_out_details';
    protected $primaryKey = 'transfer_out_detail_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = [
        'transfer_out_detail_id',
        'transfer_out_id',
        'item_id',
        'transfer_qty'
    ];

    public function transferOut()
    {
        return $this->belongsTo(TransferOut::class, 'transfer_out_id', 'transfer_out_id');
    }

    public function item()
    {
        return $this->belongsTo(TransferOut::class, 'item_id', 'item_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'TOD-';

            $latestTransferOut = static::where('transfer_out_detail_id', 'like', $prefix . '%')
                ->orderBy('transfer_out_detail_id', 'desc')
                ->first();

            if ($latestTransferOut) {
                $lastNumber = (int) substr($latestTransferOut->transfer_out_detail_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->transfer_out_detail_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
