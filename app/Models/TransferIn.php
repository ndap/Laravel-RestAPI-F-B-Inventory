<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransferIn extends Model
{
    protected $primaryKey = 'transfer_in_id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'transfer_in_id',
        'transfer_out_id',
        'receipt_date',
        'transfer_date',
        'store_source_loc_id',
        'store_dest_loc_id',
        'receiver_user_id',
        'notes',
        'created_by_id',
        'created_at',
        'updated_at',
        'approved_scm_by_id',
        'approved_scm_at',
        'rejected_by_id',
        'rejected_at',
        'rejected_reason',
        'isTransfer'
    ];

    public function transferInDetail()
    {
        return $this->hasMany(TransferInDetail::class, 'transfer_in_id', 'transfer_in_id');
    }

    public function transferInAttachTrans()
    {
        return $this->hasMany(TIAttachTrans::class, 'transfer_in_id', 'transfer_in_id');
    }

    public function transferOut()
    {
        return $this->belongsTo(TransferOut::class, 'transfer_out_id', 'transfer_out_id');
    }

    public function sourceLocation()
    {
        return $this->belongsTo(StoreLocation::class, 'store_source_loc_id', 'store_location_id');
    }
    public function destinationLocation()
    {
        return $this->belongsTo(StoreLocation::class, 'store_dest_loc_id', 'store_location_id');
    }

    public function receiverUser()
    {
        return $this->belongsTo(User::class, 'receiver_user_id', 'employee_id');
    }
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id', 'employee_id');
    }
    public function approvedSCMBy()
    {
        return $this->belongsTo(User::class, 'approved_scm_by_id', 'employee_id');
    }
    public function rejectedBy()
    {
        return $this->belongsTo(User::class, 'rejected_by_id', 'employee_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'TI-';

            $latestTransferIn = static::where('transfer_in_id', 'like', $prefix . '%')
                ->orderBy('transfer_in_id', 'desc')
                ->first();

            if ($latestTransferIn) {
                $lastNumber = (int) substr($latestTransferIn->transfer_in_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->transfer_in_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
