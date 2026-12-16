<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class OperationalExpense extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $casts = [
        'expense_date' => 'date',
        'amount'       => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}