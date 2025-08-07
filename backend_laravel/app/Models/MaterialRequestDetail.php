<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaterialRequestDetail extends Model
{
    protected $fillable = [
        'material_request_id',
        'item_id',
        'quantity'
    ];
}
