<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MRSumTrans extends Model
{
    protected $table = 'mr_sum_trans';
    protected $primaryKey = 'mr_sum_trans_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'mr_sum_trans_id',
        'material_request_id',
        'material_request_sum_id'
    ];

    public function materialRequest(): BelongsTo
    {
        return $this->belongsTo(MaterialRequest::class, 'material_request_id', 'material_request_id');
    }

    public function materialRequestSummarize(): BelongsTo
    {
        return $this->belongsTo(MaterialRequestSummarize::class, 'material_request_sum_id', 'material_request_sum_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'MRS-TRANS-';
            $date = now()->format('Ymd');

            $latestMaterialSumTrans = static::where('mr_sum_trans_id', 'like', $prefix . '%')
                ->orderBy('mr_sum_trans_id', 'desc')
                ->first();

            if ($latestMaterialSumTrans) {
                $lastNumber = (int) substr($latestMaterialSumTrans->mr_sum_trans_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->mr_sum_trans_id = $prefix . sprintf('%05d', $nextNumber);
        });
    }
}
