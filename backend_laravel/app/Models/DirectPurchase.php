<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DirectPurchase extends Model
{

    protected $fillable = [
        'direct_purchase_id',
        'purchase_date',
        'purchase_store_name',
        'expense_id',
        'total_dir_purch',
        'notes',
        'status',
        'store_id',
        'created_by_id',
        'created_at',
        'updated_at',
        'approved_am_by_id',
        'approved_am_at',
        'approved_scm_by_id',
        'approved_scm_at',
        'approved_acc_by_id',
        'approved_acc_at',
        'rejected_by_id',
        'rejected_at',
        'inInterface',
    ];


}