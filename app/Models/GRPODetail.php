<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GRPODetail extends Model
{
    protected $table = 'grpo_details';
    protected $primaryKey = 'grpo_detail_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = [
        'grpo_detail_id',
        'grpo_id',
        'item_id',
        'remaining_qty',
        'quantity',
        'UoM'
    ];

    public function GRPOs()
    {
        return $this->belongsTo(GRPO::class, 'grpo_id', 'grpo_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id', 'item_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'GRPOD-';

            $latestGRPO = static::where('grpo_detail_id', 'like', $prefix . '%')
                ->orderBy('grpo_detail_id', 'desc')
                ->first();

            if ($latestGRPO) {
                $lastNumber = (int) substr($latestGRPO->grpo_detail_id, -3);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->grpo_detail_id = $prefix . sprintf('%03d', $nextNumber);
        });
    }
}
