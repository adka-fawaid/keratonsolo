@extends('layouts.app')

@section('title', $sale ? 'Koreksi transaksi' : 'Input penjualan')

@section('content')
    @php
        $initialItems = $sale?->items->map(fn ($item) => ['ticket_category_id' => $item->ticket_category_id, 'quantity' => $item->quantity])->all()
            ?? [['ticket_category_id' => $categories->first()?->id, 'quantity' => 1]];
        $money = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    @endphp
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.6fr)_minmax(300px,.8fr)]">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="text-xl font-semibold">{{ $sale ? 'Koreksi transaksi' : 'Transaksi penjualan tiket' }}</h2><p class="mt-1 text-sm text-slate-500">Pilih kategori dan masukkan jumlah tiket. Harga mengambil master tarif yang aktif.</p></div>@if ($sale)<span class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold">{{ $sale->invoice_number }}</span>@endif</div>
            <form method="post" action="{{ $sale ? route('cashier.sales.update', $sale) : route('cashier.sales.store') }}" class="mt-7" id="sale-form">
                @csrf @if ($sale) @method('put') @endif
                @unless ($sale)<input type="hidden" name="submission_token" value="{{ $submissionToken }}">@endunless
                <div class="grid gap-4 sm:grid-cols-2"><label class="text-sm font-medium">Tanggal transaksi<input type="date" name="transaction_date" value="{{ old('transaction_date', $sale?->transaction_date->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required class="mt-2 block w-full rounded-xl border-slate-300 text-sm focus:border-amber-600 focus:ring-amber-600"></label><label class="text-sm font-medium">Status pembayaran<input value="PAID" readonly class="mt-2 block w-full rounded-xl border-slate-200 bg-slate-50 text-sm font-semibold text-emerald-700"></label></div>
                <div class="mt-7 flex items-center justify-between"><h3 class="font-semibold">Rincian tiket</h3><button type="button" id="add-item" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold hover:bg-slate-50">＋ Tambah kategori</button></div>
                <div id="sale-items" class="mt-3 space-y-3">
                    @foreach ($initialItems as $index => $item)
                        <div class="sale-item grid gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:grid-cols-[minmax(0,1.4fr)_120px_minmax(130px,.8fr)_40px] sm:items-end" data-index="{{ $index }}">
                            <label class="text-xs font-semibold text-slate-500">Kategori<select name="items[{{ $index }}][ticket_category_id]" class="category-select mt-1 block w-full rounded-lg border-slate-300 bg-white text-sm" required>@foreach ($categories as $category)<option value="{{ $category->id }}" data-price="{{ $category->price }}" @selected((int) $item['ticket_category_id'] === $category->id)>{{ $category->name }} · {{ $money($category->price) }}</option>@endforeach</select></label>
                            <label class="text-xs font-semibold text-slate-500">Jumlah<input name="items[{{ $index }}][quantity]" type="number" min="1" max="10000" value="{{ $item['quantity'] }}" class="quantity-input mt-1 block w-full rounded-lg border-slate-300 bg-white text-sm" required></label>
                            <div class="text-xs font-semibold text-slate-500">Subtotal<p class="subtotal mt-2 text-sm font-bold text-slate-900">Rp 0</p></div>
                            <button type="button" class="remove-item grid size-10 place-items-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Hapus kategori">×</button>
                        </div>
                    @endforeach
                </div>
                <template id="item-template"><div class="sale-item grid gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:grid-cols-[minmax(0,1.4fr)_120px_minmax(130px,.8fr)_40px] sm:items-end" data-index="__INDEX__"><label class="text-xs font-semibold text-slate-500">Kategori<select name="items[__INDEX__][ticket_category_id]" class="category-select mt-1 block w-full rounded-lg border-slate-300 bg-white text-sm" required>@foreach ($categories as $category)<option value="{{ $category->id }}" data-price="{{ $category->price }}">{{ $category->name }} · {{ $money($category->price) }}</option>@endforeach</select></label><label class="text-xs font-semibold text-slate-500">Jumlah<input name="items[__INDEX__][quantity]" type="number" min="1" max="10000" value="1" class="quantity-input mt-1 block w-full rounded-lg border-slate-300 bg-white text-sm" required></label><div class="text-xs font-semibold text-slate-500">Subtotal<p class="subtotal mt-2 text-sm font-bold text-slate-900">Rp 0</p></div><button type="button" class="remove-item grid size-10 place-items-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Hapus kategori">×</button></div></template>
                <label class="mt-6 block text-sm font-medium">Catatan opsional<textarea name="notes" rows="3" maxlength="2000" class="mt-2 block w-full rounded-xl border-slate-300 text-sm focus:border-amber-600 focus:ring-amber-600">{{ old('notes', $sale?->notes) }}</textarea></label>
                <div class="mt-7 flex flex-wrap justify-end gap-3"><a href="{{ route('cashier.sales.index') }}" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold">Kembali</a><button type="reset" id="reset-sale" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold">Reset form</button><button type="submit" data-submit-sale class="rounded-xl bg-[#12345b] px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-950/15 hover:bg-[#1b477c]">{{ $sale ? 'Simpan koreksi' : 'Cetak Tiket' }}</button></div>
            </form>
        </section>
        <aside class="h-fit rounded-2xl bg-[#102744] p-6 text-white shadow-lg"><p class="text-sm text-slate-300">Ringkasan pembayaran</p><div class="mt-6 flex justify-between border-b border-white/15 pb-4 text-sm"><span>Total jenis tiket</span><strong id="item-count">1</strong></div><div class="mt-4 flex justify-between border-b border-white/15 pb-4 text-sm"><span>Total tiket</span><strong id="ticket-count">1</strong></div><div class="mt-6 text-sm text-slate-300">Total transaksi</div><p id="sale-total" class="mt-1 text-3xl font-bold">Rp 0</p><div class="mt-6 rounded-xl bg-white/10 p-4 text-xs leading-5 text-slate-200">Harga disimpan sebagai snapshot pada transaksi. Koreksi hanya dapat dilakukan oleh kasir pemilik transaksi.</div></aside>
    </div>
    <script>
        (() => {
            const list = document.getElementById('sale-items');
            const money = amount => 'Rp ' + new Intl.NumberFormat('id-ID').format(amount);
            const recalculate = () => {
                let total = 0;
                let tickets = 0;
                list.querySelectorAll('.sale-item').forEach(row => {
                    const option = row.querySelector('.category-select').selectedOptions[0];
                    const quantity = Number(row.querySelector('.quantity-input').value || 0);
                    const subtotal = Number(option.dataset.price || 0) * quantity;
                    row.querySelector('.subtotal').textContent = money(subtotal);
                    total += subtotal;
                    tickets += quantity;
                });
                document.getElementById('sale-total').textContent = money(total);
                document.getElementById('ticket-count').textContent = tickets;
                document.getElementById('item-count').textContent = list.querySelectorAll('.sale-item').length;
            };
            const renumber = () => list.querySelectorAll('.sale-item').forEach((row, index) => {
                row.dataset.index = index;
                row.querySelectorAll('[name]').forEach(input => input.name = input.name.replace(/items\[\d+\]/, `items[${index}]`));
            });
            document.getElementById('add-item').addEventListener('click', () => {
                const index = list.querySelectorAll('.sale-item').length;
                list.insertAdjacentHTML('beforeend', document.getElementById('item-template').innerHTML.replaceAll('__INDEX__', index));
                recalculate();
            });
            list.addEventListener('input', recalculate);
            list.addEventListener('change', recalculate);
            list.addEventListener('click', event => {
                if (event.target.closest('.remove-item') && list.querySelectorAll('.sale-item').length > 1) {
                    event.target.closest('.sale-item').remove();
                    renumber();
                    recalculate();
                }
            });
            document.getElementById('reset-sale').addEventListener('click', () => setTimeout(recalculate));
            const submitButton = document.querySelector('[data-submit-sale]');
            document.getElementById('sale-form').addEventListener('submit', () => {
                if (!submitButton || !document.getElementById('sale-form').reportValidity()) return;
                submitButton.disabled = true;
                submitButton.textContent = 'Menyimpan transaksi...';
            });
            recalculate();
        })();
    </script>
@endsection
