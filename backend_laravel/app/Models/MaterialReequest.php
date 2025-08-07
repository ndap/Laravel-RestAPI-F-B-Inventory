<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MaterialReequest extends Model
{
    protected $fillable = [
        'material_request_id',
        'requested_date',
        'due_date',
        'reason',
        'status',
        'created_by_id',
        'created_at',
        'updated_at',
        'approved_am_by_id',
        'approved_am_at',
        'rejected_by_id',
        'rejected_at',
        'rejected_reason',
        'isSubmission'
    ];

    public function materialRequestDetail(): HasMany
    {
        return $this->hasMany(MaterialRequestDetail::class, 'material_request_id', 'material_request_id');
    }

    public function createdBy(): HasOne
    {
        return $this->hasOne(User::class, 'created_by_id', 'employee_id');
    }

    public function approvedAreaManagerBy(): HasOne
    {
        return $this->hasOne(User::class, 'approved_am_by_id', 'employee_id');
    }

    public function rejectedBy(): HasOne
    {
        return $this->hasOne(User::class, 'rejected_by_id', 'employee_id');
    }
}
