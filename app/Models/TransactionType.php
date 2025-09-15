<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionType extends Model
{
    protected $primaryKey = 'transaction_type_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'transaction_type_id',
        'type_name',
        'isActive',
    ];

    public function itemUoMTypeTrans()
    {
        return $this->hasMany(ItemUoMTypeTrans::class, 'transaction_type_id', 'transaction_type_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'TRS-';
            $date = now()->format('Ymd');

            $latestTransaction = static::where('transaction_type_id', 'like', $prefix . '%')
                ->orderBy('transaction_type_id', 'desc')
                ->first();

            if ($latestTransaction) {
                $lastNumber = (int) substr($latestTransaction->transaction_type_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->transaction_type_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
