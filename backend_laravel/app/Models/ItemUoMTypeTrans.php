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
}
