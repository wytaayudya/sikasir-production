<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceChangeRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'old_buy_price',
        'new_buy_price',
        'old_sell_price',
        'new_sell_price',
        'reason',
        'status',
        'requested_by',
        'reviewed_by',
        'reviewed_at',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'old_buy_price' => 'integer',
            'new_buy_price' => 'integer',
            'old_sell_price' => 'integer',
            'new_sell_price' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
