<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Item extends Model
{
    protected $primaryKey = 'item_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'item_id',
        'item_name',
        'isActive',
        'created_at',
        'updated_at',
    ];

    public function itemUoMTypeTrans()
    {
        return $this->hasOne(ItemUoMTypeTrans::class, 'item_id', 'item_id');
    }

    public function materialRequestDetail(): HasOne
    {
        return $this->hasOne(MaterialRequestDetail::class, 'item_id', 'item_id');
    }
}
