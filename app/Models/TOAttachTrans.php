<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TOAttachTrans extends Model
{
    protected $table = 'to_attach_trans';
    protected $primaryKey = 'to_attach_trans_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = [
        'to_attach_trans_id',
        'transfer_out_id',
        'attachment_id'
    ];

    public function transferOut()
    {
        return $this->belongsTo(TransferOut::class, 'transfer_out_id', 'transfer_out_id');
    }

    public function attachment()
    {
        return $this->belongsTo(Attachment::class, 'attachment_id', 'attachment_id');
    }
}
