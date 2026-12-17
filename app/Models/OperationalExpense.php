<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OperationalExpense extends Model
{
    use HasUuids, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'expense_date' => 'date',
        'amount'       => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
