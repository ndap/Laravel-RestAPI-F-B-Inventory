<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransferInDetail extends Model
{
    protected $primaryKey = 'transfer_in_detail_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = [
        'transfer_in_detail_id',
        'transfer_in_id',
        'item_id',
        'transfer_qty',
        'received_qty'
    ];

    public function transferIn()
    {
        return $this->belongsTo(TransferIn::class, 'transfer_in_id', 'transfer_in_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id', 'item_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'TID-';

            $latestTransferIn = static::where('transfer_in_detail_id', 'like', $prefix . '%')
                ->orderBy('transfer_in_detail_id', 'desc')
                ->first();

            if ($latestTransferIn) {
                $lastNumber = (int) substr($latestTransferIn->transfer_in_detail_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->transfer_in_detail_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
