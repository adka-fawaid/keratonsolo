<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Sale;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaleService
{
    public function save(array $data, User $user, ?Sale $sale = null): Sale
    {
        $submissionToken = $sale === null ? ($data['submission_token'] ?? null) : null;

        try {
            return DB::transaction(function () use ($data, $user, $sale, $submissionToken): Sale {
                if ($sale === null && $submissionToken !== null) {
                    $existingSale = Sale::query()->where('submission_token', $submissionToken)->first();
                    if ($existingSale !== null) {
                        abort_unless((int) $existingSale->user_id === (int) $user->id, 409, 'Token pengiriman sudah digunakan.');

                        return $existingSale;
                    }
                }

                $categories = TicketCategory::query()
                    ->whereIn('id', collect($data['items'])->pluck('ticket_category_id'))
                    ->where('is_active', true)->get()->keyBy('id');
                abort_unless($categories->count() === count($data['items']), 422, 'Salah satu kategori tiket tidak aktif.');
                $oldValues = $sale ? $sale->load('items')->toArray() : null;
                $items = collect($data['items'])->map(function (array $item) use ($categories): array {
                    $category = $categories->get((int) $item['ticket_category_id']);
                    $quantity = (int) $item['quantity'];

                    return [
                        'ticket_category_id' => $category->id,
                        'category_name_snapshot' => $category->name,
                        'unit_price' => $category->price,
                        'quantity' => $quantity,
                        'subtotal' => $category->price * $quantity,
                    ];
                });
                $attributes = [
                    'user_id' => $sale?->user_id ?? $user->id,
                    'transaction_date' => $data['transaction_date'],
                    'total_quantity' => $items->sum('quantity'),
                    'gross_amount' => $items->sum('subtotal'),
                    'payment_status' => $sale?->payment_status ?? 'paid',
                    'notes' => $data['notes'] ?? null,
                ];

                if ($sale) {
                    $sale->fill($attributes)->save();
                    $sale->items()->delete();
                } else {
                    $sale = Sale::query()->create($attributes + [
                        'invoice_number' => $this->invoiceNumber(),
                        'submission_token' => $submissionToken,
                        'receipt_token' => (string) Str::uuid(),
                    ]);
                }

                $sale->items()->createMany($items->all());
                $sale->load('items');
                AuditLog::query()->create([
                    'user_id' => $user->id,
                    'action' => $sale->wasRecentlyCreated ? 'sale.created' : 'sale.updated',
                    'model_type' => Sale::class,
                    'model_id' => $sale->id,
                    'old_values' => $oldValues,
                    'new_values' => $sale->toArray(),
                    'description' => $sale->wasRecentlyCreated ? 'Transaksi penjualan dibuat.' : 'Transaksi penjualan dikoreksi.',
                ]);

                return $sale;
            });
        } catch (QueryException $exception) {
            if ($submissionToken !== null) {
                $existingSale = Sale::query()->where('submission_token', $submissionToken)->first();
                if ($existingSale !== null) {
                    abort_unless((int) $existingSale->user_id === (int) $user->id, 409, 'Token pengiriman sudah digunakan.');

                    return $existingSale;
                }
            }

            throw $exception;
        }
    }

    private function invoiceNumber(): string
    {
        do {
            $number = 'KRS-'.now()->format('Ymd').'-'.strtoupper(str()->random(6));
        } while (Sale::query()->where('invoice_number', $number)->exists());

        return $number;
    }
}
