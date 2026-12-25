<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['recipient', 'ticket_category_id', 'tariff', 'tax_rate', 'is_active'])]
class DistributionTariff extends Model
{
    protected function casts(): array
    {
        return ['tariff' => 'integer', 'tax_rate' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'ticket_category_id');
    }
}
