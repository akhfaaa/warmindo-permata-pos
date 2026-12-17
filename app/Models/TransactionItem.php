<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TransactionItem extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $casts = [
        'modifiers_json'    => 'array',
        'quantity'          => 'integer',
        'unit_price'        => 'float',
        'item_hpp_snapshot' => 'float',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
