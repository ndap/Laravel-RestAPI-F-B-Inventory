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

    public function GRPOs()
    {
        return $this->hasOne(GRPO::class, 'expense_type_id', 'expense_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $prefix = 'EXP-';
            $date = now()->format('Ymd');

            $latestExpense = static::where('expense_id', 'like', $prefix . '%')
                ->orderBy('expense_id', 'desc')
                ->first();

            if ($latestExpense) {
                $lastNumber = (int) substr($latestExpense->expense_id, -5);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $model->expense_id = $prefix . sprintf('%05d', $nextNumber);
        });
    }
}
