<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemUoMTypeTrans extends Model
{
    protected $table = 'item_uom_type_trans';
    protected $primaryKey = 'iut_trans_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'iut_trans_id',
        'uom_id',
        'item_id',
        'transaction_type_id',
        'isActive',
        'created_at',
        'updated_at',
    ];

    public function uom()
    {
        return $this->belongsTo(UoM::class, 'uom_id', 'uom_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id', 'item_id');
    }

    public function transactionType()
    {
        return $this->belongsTo(TransactionType::class, 'transaction_type_id', 'transaction_type_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'ITM-TRANS-';
            $date = now()->format('Ymd');

            $latestItemUoMTrans = static::where('iut_trans_id', 'like', $prefix . '%')
                ->orderBy('iut_trans_id', 'desc')
                ->first();

            if ($latestItemUoMTrans) {
                $lastNumber = (int) substr($latestItemUoMTrans->iut_trans_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->iut_trans_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
