<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->uuid('submission_token')->nullable()->unique();
        });

        Schema::create('issued_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_item_id')->constrained()->cascadeOnDelete();
            $table->uuid('token')->unique();
            $table->timestamps();
        });

        DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.payment_status', 'paid')
            ->select(['sale_items.id as sale_item_id', 'sale_items.quantity'])
            ->orderBy('sale_items.id')
            ->chunkById(100, function ($items): void {
                $rows = [];
                $timestamp = now();

                foreach ($items as $item) {
                    for ($number = 0; $number < (int) $item->quantity; $number++) {
                        $rows[] = [
                            'sale_item_id' => $item->sale_item_id,
                            'token' => (string) Str::uuid(),
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ];

                        if (count($rows) === 500) {
                            DB::table('issued_tickets')->insert($rows);
                            $rows = [];
                        }
                    }
                }

                if ($rows !== []) {
                    DB::table('issued_tickets')->insert($rows);
                }
            }, 'sale_items.id', 'sale_item_id');
    }

    public function down(): void
    {
        Schema::dropIfExists('issued_tickets');
        Schema::table('sales', function (Blueprint $table): void {
            $table->dropUnique('sales_submission_token_unique');
            $table->dropColumn('submission_token');
        });
    }
};
