<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransferOut extends Model
{
    protected $primaryKey = 'transfer_out_id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'transfer_out_id',
        'transfer_date',
        'store_source_loc_id',
        'store_dest_loc_id',
        'notes',
        'created_by_id',
        'created_at',
        'approved_am_by_id',
        'approved_am_at',
        'rejected_by_id',
        'rejected_at',
        'updated_at',
        'isTransfer_in'
    ];

    public function transferOutDetail()
    {
        return $this->hasMany(TransferOutDetail::class, 'transfer_out_id', 'transfer_out_id');
    }

    public function transferOutAttachTrans()
    {
        return $this->hasMany(TOAttachTrans::class, 'transfer_out_id', 'transfer_out_id');
    }

    public function sourceLocation()
    {
        return $this->belongsTo(StoreLocation::class, 'store_source_loc_id', 'store_location_id');
    }

    public function destinationLocation()
    {
        return $this->belongsTo(StoreLocation::class, 'store_dest_loc_id', 'store_location_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id', 'employee_id');
    }

    public function approvedAreaManagerBy()
    {
        return $this->belongsTo(User::class, 'approved_am_by_id', 'employee_id');
    }

    public function rejectedBy()
    {
        return $this->belongsTo(User::class, 'rejected_by_id', 'employee_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'TO-';

            $latestTransferOut = static::where('transfer_out_id', 'like', $prefix . '%')
                ->orderBy('transfer_out_id', 'desc')
                ->first();

            if ($latestTransferOut) {
                $lastNumber = (int) substr($latestTransferOut->transfer_out_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->transfer_out_id = $prefix . sprintf('%05d', $nextNumber);
        });
    }
}
