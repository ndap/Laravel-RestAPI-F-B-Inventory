<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GRPOAttachTrans extends Model
{
    protected $table = 'grpo_attach_trans';
    protected $primaryKey = 'grpo_attach_trans_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = [
        'grpo_attach_trans_id',
        'grpo_id',
        'attachment_id'
    ];

    public function GRPOs()
    {
        return $this->belongsTo(GRPO::class, 'grpo_id', 'grpo_id');
    }

    public function attachment()
    {
        return $this->belongsTo(Attachment::class, 'attachment_id', 'attachment_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'GRPOD-ATT-';

            $latestGRPO = static::where('grpo_attach_trans_id', 'like', $prefix . '%')
                ->orderBy('grpo_attach_trans_id', 'desc')
                ->first();

            if ($latestGRPO) {
                $lastNumber = (int) substr($latestGRPO->grpo_attach_trans_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->grpo_attach_trans_id = $prefix . sprintf('%05d', $nextNumber);
        });
    }
}
