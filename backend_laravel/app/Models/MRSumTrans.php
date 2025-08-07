<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MRSumTrans extends Model
{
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
}
