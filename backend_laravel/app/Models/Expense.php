<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Expense extends Model
{
    protected $primaryKey = 'expense_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'expense_id',
        'expense_name',
    ];

    public function directPurchase(): HasOne
    {
        return $this->hasOne(DirectPurchase::class, 'expense_id', 'expense_id');
    }
}
