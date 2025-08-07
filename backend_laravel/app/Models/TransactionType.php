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
        'transaction_type_name',
        'isActive',
    ];

    public function itemUoMTypeTrans()
    {
        return $this->hasOne(ItemUoMTypeTrans::class, 'transaction_type_id', 'transaction_type_id');
    }
}
