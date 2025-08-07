<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DirAttachTrans extends Model
{
    protected $fillable = [
        'direct_purchase_id',
        'attachment_id'
    ];

    public function directPurchase(): BelongsTo
    {
        return $this->belongsTo(DirectPurchase::class, 'direct_purchase_id', 'direct_purchase_id');
    }

    public function attachment(): BelongsTo
    {
        return $this->belongsTo(Attachment::class, 'attachment_id', 'attachment_id');
    }
}
