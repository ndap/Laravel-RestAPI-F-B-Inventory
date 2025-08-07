<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UoM extends Model
{
    protected $primaryKey = 'uom_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uom_id',
        'uom_name',
        'isActive',
        'created_at',
        'updated_at',
    ];

    public function itemUoMTypeTrans()
    {
        return $this->hasOne(ItemUoMTypeTrans::class, 'uom_id', 'uom_id');
    }
}
