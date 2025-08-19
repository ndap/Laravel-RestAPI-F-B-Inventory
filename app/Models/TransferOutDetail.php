<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransferOutDetail extends Model
{
    protected $table = 'transfer_out_details';
    protected $primaryKey = 'transfer_out_detail_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = [
        'transfer_out_detail_id',
        'transfer_out_id',
        'item_id',
        'transfer_qty'
    ];

    public function transferOut()
    {
        return $this->belongsTo(TransferOut::class, 'transfer_out_id', 'transfer_out_id');
    }

    public function item()
    {
        return $this->belongsTo(TransferOut::class, 'item_id', 'item_id');
    }
}
