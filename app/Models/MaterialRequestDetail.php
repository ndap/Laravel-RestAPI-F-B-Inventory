<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialRequestDetail extends Model
{

    protected $primaryKey = 'material_request_detail_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'material_request_detail_id',
        'material_request_id',
        'item_id',
        'quantity'
    ];

    public function materialRequest(): BelongsTo
    {
        return $this->belongsTo(MaterialRequest::class, 'material_request_id', 'material_request_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id', 'item_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'MTRD-';

            $latestMaterialDetail = static::where('material_request_detail_id', 'like', $prefix . '%')
                ->orderBy('material_request_detail_id', 'desc')
                ->first();

            if ($latestMaterialDetail) {
                $lastNumber = (int) substr($latestMaterialDetail->material_request_detail_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->material_request_detail_id = $prefix . sprintf('%05d', $nextNumber);
            $model->created_at = now();
            $model->updated_at = null;
        });
    }
}
