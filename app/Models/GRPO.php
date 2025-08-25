<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GRPO extends Model
{
    protected $table = 'grpo_s';
    protected $primaryKey = 'grpo_id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'grpo_id',
        'purchase_order_id',
        'receive_date',
        'expense_type_id',
        'shipper_user_id',
        'receiver_user_id',
        'vendor_code',
        'vendor_name',
        'notes',
        'status',
        'created_by_id',
        'created_at',
        'updated_at',
        'approved_sc_by_id',
        'approved_sc_at',
        'rejected_sc_by_id',
        'rejected_sc_at',
        'rejected_reason'
    ];

    public function GRPODetail()
    {
        return $this->hasMany(GRPODetail::class, 'grpo_id', 'grpo_id');
    }

    public function GRPOAttachTrans()
    {
        return $this->hasMany(GRPOAttachTrans::class, 'grpo_id', 'grpo_id');
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id', 'purchase_order_id');
    }

    public function expenseType()
    {
        return $this->belongsTo(Expense::class, 'expense_type_id', 'expense_id');
    }

    public function shipperUser()
    {
        return $this->belongsTo(User::class, 'shipper_user_id', 'employee_id');
    }
    public function receiverUser()
    {
        return $this->belongsTo(User::class, 'receiver_user_id', 'employee_id');
    }
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id', 'employee_id');
    }
    public function approvedSCBy()
    {
        return $this->belongsTo(User::class, 'approved_sc_by_id', 'employee_id');
    }
    public function rejectedSCBy()
    {
        return $this->belongsTo(User::class, 'rejected_sc_by_id', 'employee_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'GRPO-';

            $latestGRPO = static::where('grpo_id', 'like', $prefix . '%')
                ->orderBy('grpo_id', 'desc')
                ->first();

            if ($latestGRPO) {
                $lastNumber = (int) substr($latestGRPO->grpo_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->grpo_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
