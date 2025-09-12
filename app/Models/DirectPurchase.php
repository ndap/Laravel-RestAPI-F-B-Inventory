<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DirectPurchase extends Model
{
    protected $primaryKey = 'direct_purchase_id';
    public $incrementing = false;
    protected $keyType = 'string';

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
        'rejected_reason',
        'inInterface',
    ];

    public function directPurchaseDetail(): HasMany
    {
        return $this->hasMany(DirectPurchaseDetail::class, 'direct_purchase_id', 'direct_purchase_id');
    }

    public function dirAttachTrans(): HasMany
    {
        return $this->hasMany(DirAttachTrans::class, 'direct_purchase_id', 'direct_purchase_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id', 'employee_id');
    }

    public function approveAreaManagerBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_am_by_id', 'employee_id');
    }

    public function approveSCMBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_scm_by_id', 'employee_id');
    }

    public function approveAccountingBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_acc_by_id', 'employee_id');
    }

    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by_id', 'employee_id');
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class, 'expense_id', 'expense_id');
    }

    public function storeLocation()
    {
        return $this->belongsTo(StoreLocation::class, 'store_id', 'store_location_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'DP-';
            $date = now()->format('Ymd');

            $latestDirectPurchase = static::where('direct_purchase_id', 'like', $prefix . '%')
                ->orderBy('direct_purchase_id', 'desc')
                ->first();

            if ($latestDirectPurchase) {
                $lastNumber = (int) substr($latestDirectPurchase->direct_purchase_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->direct_purchase_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
