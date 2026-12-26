<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['invoice_number', 'user_id', 'transaction_date', 'total_quantity', 'gross_amount', 'payment_status', 'notes', 'submission_token', 'receipt_token'])]
class Sale extends Model
{
    protected function casts(): array
    {
        return ['transaction_date' => 'date', 'total_quantity' => 'integer', 'gross_amount' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }
}
