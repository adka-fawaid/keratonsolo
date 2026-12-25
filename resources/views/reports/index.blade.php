@extends('layouts.app')

@section('title', $title)

@section('content')
    @php
        $moneyColumns = collect($rows->first() ?? [])->keys()->filter(fn ($key) => str_contains(strtolower($key), 'nominal') || str_contains(strtolower($key), 'pajak') || str_contains(strtolower($key), 'nett') || str_contains(strtolower($key), 'fee') || str_contains(strtolower($key), 'makan') || str_contains(strtolower($key), 'income') || str_contains(strtolower($key), 'setoran'))->values()->all();
        $formatCell = fn (string $column, int|string $value): string => in_array($column, $moneyColumns, true) ? 'Rp '.number_format((int) $value, 0, ',', '.') : (string) $value;
    @endphp
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <div class="print-title hidden"><h1 class="text-xl font-bold">{{ $title }}</h1><p class="mt-1 text-sm">Periode {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</p></div>
        <div class="no-print flex flex-wrap items-end justify-between gap-4">
            <div><h2 class="text-xl font-semibold">{{ $title }}</h2><p class="mt-1 text-sm text-slate-500">Data transaksi paid · {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</p></div>
            <button type="button" data-open-export class="rounded-lg bg-[#12345b] px-3 py-2 text-sm font-semibold text-white">Ekspor Excel</button>
        </div>

        <form method="get" data-auto-filter class="no-print mt-5 flex flex-wrap items-end gap-3 rounded-xl bg-slate-50 p-3">
            <label class="text-xs font-semibold text-slate-600">Dari<input type="date" name="from" value="{{ $from->toDateString() }}" class="mt-1 block rounded-lg border-slate-300 text-sm"></label>
            <label class="text-xs font-semibold text-slate-600">Sampai<input type="date" name="to" value="{{ $to->toDateString() }}" class="mt-1 block rounded-lg border-slate-300 text-sm"></label>
            <p class="pb-2 text-xs text-slate-500">Laporan berubah otomatis setelah tanggal dipilih.</p>
        </form>

        <dialog data-export-dialog class="w-[min(92vw,440px)] rounded-2xl border border-slate-200 p-0 shadow-2xl backdrop:bg-slate-950/40">
            <form method="get" action="{{ route('reports.export', ['type' => $type]) }}" class="space-y-5 p-6">
                <div><h2 class="text-lg font-semibold">Rentang ekspor Excel</h2><p class="mt-1 text-sm text-slate-500">Pilih tanggal laporan yang akan dimasukkan ke workbook.</p></div>
                <div class="grid gap-4 sm:grid-cols-2"><label class="text-sm font-medium">Dari<input type="date" name="from" value="{{ $from->toDateString() }}" required class="mt-2 block w-full rounded-xl border-slate-300 text-sm"></label><label class="text-sm font-medium">Sampai<input type="date" name="to" value="{{ $to->toDateString() }}" required class="mt-2 block w-full rounded-xl border-slate-300 text-sm"></label></div>
                <div class="flex justify-end gap-2"><button type="button" data-close-export class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Batal</button><button class="rounded-lg bg-[#12345b] px-4 py-2 text-sm font-semibold text-white">Unduh Excel</button></div>
            </form>
        </dialog>

        <div class="screen-report mt-5 overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full min-w-max border-collapse text-xs">
                <thead class="bg-[#f5eedf] text-slate-800"><tr>@foreach (($rows->first() ?? []) as $column => $_)<th class="whitespace-nowrap px-3 py-3 text-right first:text-left">{{ $column }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr class="hover:bg-slate-50">@foreach ($row as $column => $value)<td class="whitespace-nowrap px-3 py-3 {{ $loop->first ? 'font-medium' : 'text-right' }}">{{ $formatCell($column, $value) }}</td>@endforeach</tr>
                    @empty<tr><td class="px-3 py-10 text-center text-slate-500" colspan="20">Tidak ada data untuk periode ini.</td></tr>@endforelse
                </tbody>
                @if ($rows->isNotEmpty())<tfoot class="bg-blue-50 font-bold"><tr>@foreach ($totals as $column => $value)<td class="whitespace-nowrap px-3 py-3 {{ $loop->first ? '' : 'text-right' }}">{{ $loop->first ? 'TOTAL' : $formatCell($column, $value) }}</td>@endforeach</tr></tfoot>@endif
            </table>
        </div>

        <div class="print-report mt-5 hidden overflow-visible">
            <table class="w-full border-collapse text-[9px]">
                <thead class="bg-[#f5eedf] text-slate-800"><tr>@foreach (($allRows->first() ?? []) as $column => $_)<th class="border border-slate-300 px-1 py-2 text-right first:text-left">{{ $column }}</th>@endforeach</tr></thead>
                <tbody>@foreach ($allRows as $row)<tr>@foreach ($row as $column => $value)<td class="border border-slate-300 px-1 py-1 {{ $loop->first ? '' : 'text-right' }}">{{ $formatCell($column, $value) }}</td>@endforeach</tr>@endforeach</tbody>
                @if ($allRows->isNotEmpty())<tfoot class="bg-blue-50 font-bold"><tr>@foreach ($totals as $column => $value)<td class="border border-slate-300 px-1 py-2 {{ $loop->first ? '' : 'text-right' }}">{{ $loop->first ? 'TOTAL' : $formatCell($column, $value) }}</td>@endforeach</tr></tfoot>@endif
            </table>
        </div>
        <div class="no-print mt-5">{{ $rows->links() }}</div>
    </section>
@endsection
