@extends('layouts.app')

@section('title', 'LHSTP')

@section('content')
    <x-page-header title="Laporan Hasil Serah Terima Pekerjaan"
                   description="LHSTP dibuat dari kontrak tersimpan dan menyimpan snapshot data kontrak per versi.">
        <x-slot:action>
            <a href="{{ route('lhstp.create') }}" class="btn btn-primary">Buat LHSTP</a>
        </x-slot:action>
    </x-page-header>

    <x-session-alerts />

    <form method="GET" action="{{ route('lhstp.index') }}"
          class="mb-4 grid items-end gap-2 sm:grid-cols-2 lg:grid-cols-6">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari nomor, pekerjaan, PO, atau vendor"
               aria-label="Cari LHSTP" class="input lg:col-span-2">

        <select name="status" aria-label="Status" class="input input-select">
            <option value="">Semua status</option>
            @foreach (\App\Models\Lhstp::STATUSES as $option)
                <option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>
            @endforeach
        </select>

        <div class="grid gap-2 min-[400px]:grid-cols-2 lg:col-span-2">
            <label for="lhstp-date-from" class="grid gap-1 text-xs font-medium text-muted">
                Tanggal LHSTP dari
                <input id="lhstp-date-from" type="date" name="date_from" value="{{ $dateFrom }}" class="input min-w-0">
            </label>
            <label for="lhstp-date-to" class="grid gap-1 text-xs font-medium text-muted">
                Tanggal LHSTP sampai
                <input id="lhstp-date-to" type="date" name="date_to" value="{{ $dateTo }}" class="input min-w-0">
            </label>
        </div>

        <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-6">
            <button type="submit" class="btn btn-secondary">Terapkan</button>
            @if ($search !== '' || $status !== '' || $dateFrom !== '' || $dateTo !== '')
                <a href="{{ route('lhstp.index') }}" class="text-sm text-muted underline-offset-2 hover:underline">Reset</a>
            @endif
        </div>
    </form>

    @php
        $activeFilters = array_filter([
            $search !== '' ? 'Pencarian: '.$search : null,
            $status !== '' ? 'Status: '.$status : null,
            $dateFrom !== '' ? 'Dari: '.$dateFrom : null,
            $dateTo !== '' ? 'Sampai: '.$dateTo : null,
        ]);
    @endphp
    @if ($activeFilters)
        <p class="mb-3 text-sm break-words text-muted">Filter aktif · {{ implode(' · ', $activeFilters) }}</p>
    @endif

    <div class="record-table-shell rounded-xl border border-line bg-surface">
        <table role="table" aria-label="Daftar LHSTP" class="record-table text-sm">
            <colgroup>
                <col class="w-[16%]">
                <col class="w-[23%]">
                <col class="w-[17%]">
                <col class="w-[14%]">
                <col class="w-[18%]">
                <col class="w-[12%]">
            </colgroup>
            <thead role="rowgroup" class="bg-app">
                <tr role="row">
                    <th scope="col" role="columnheader" class="table-head">LHSTP</th>
                    <th scope="col" role="columnheader" class="table-head">Pekerjaan</th>
                    <th scope="col" role="columnheader" class="table-head">Vendor</th>
                    <th scope="col" role="columnheader" class="table-head">Periode</th>
                    <th scope="col" role="columnheader" class="table-head text-right">Nilai Pembayaran</th>
                    <th scope="col" role="columnheader" class="table-head">Status</th>
                </tr>
            </thead>
            <tbody role="rowgroup" class="divide-y divide-line">
                @forelse ($lhstps as $lhstp)
                    @php($version = $lhstp->currentVersion)
                    <tr role="row" class="transition-colors duration-150 hover:bg-app/60">
                        <td role="cell" data-label="LHSTP">
                            <div>
                                <a href="{{ route('lhstp.show', $lhstp) }}" class="font-medium hover:underline">{{ $lhstp->lhstp_number }}</a>
                                <p class="mt-0.5 text-xs text-muted">{{ $version ? \App\Support\Format::tanggal($version->lhstp_date) : '—' }}</p>
                            </div>
                        </td>
                        <td role="cell" data-label="Pekerjaan">
                            <div>
                                <a href="{{ route('lhstp.show', $lhstp) }}" class="hover:underline">{{ $version?->work_name_snapshot ?? '—' }}</a>
                                <p class="mt-0.5 text-xs text-muted">PO {{ $version?->po_number_snapshot ?? '—' }}</p>
                            </div>
                        </td>
                        <td role="cell" data-label="Vendor">{{ $version?->vendor_name_snapshot ?? '—' }}</td>
                        <td role="cell" class="text-muted" data-label="Periode">{{ $version?->work_period ?? '—' }}</td>
                        <td role="cell" class="record-table-value tabular-nums" data-label="Nilai Pembayaran">
                            {{ $version ? \App\Support\Format::rupiah($version->total_payment, 2) : '—' }}
                        </td>
                        <td role="cell" data-label="Status">
                            <div class="space-y-1">
                                <x-document-status :status="$lhstp->status" />
                                <a href="{{ route('lhstp.show', $lhstp) }}" class="block text-sm font-medium text-primary hover:underline"
                                   aria-label="Detail LHSTP {{ $lhstp->lhstp_number }}">Detail</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr role="row">
                        <td role="cell" colspan="6" class="px-4 py-8 text-center text-muted">Belum ada LHSTP.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $lhstps->links() }}</div>
@endsection
