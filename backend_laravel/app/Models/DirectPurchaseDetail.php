<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DirectPurchaseDetail extends Model
{
    protected $primaryKey = 'direct_purchase_detail_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'direct_purchase_detail_id',
        'direct_purchase_id',
        'item_id',
        'quantity',
        'item_price',
        'item_total_price'
    ];

    public function directPurchase(): BelongsTo
    {
        return $this->belongsTo(DirectPurchase::class, 'direct_purchase_id', 'direct_purchase_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id', 'item_id');
    }
}
