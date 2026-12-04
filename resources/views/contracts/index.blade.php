@extends('layouts.app')

@section('title', 'Kontrak')

@section('content')
    <x-page-header title="Contract Management"
                   description="Kontrak menjadi sumber data LHSTP. PO Number unik untuk satu kontrak dan satu vendor.">
        <x-slot:action>
            <a href="{{ route('contracts.create') }}" class="btn btn-primary">Buat Kontrak</a>
        </x-slot:action>
    </x-page-header>

    <x-session-alerts />

    <form method="GET" action="{{ route('contracts.index') }}"
          class="mb-4 grid items-end gap-2 sm:grid-cols-2 lg:grid-cols-4">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari PO, pekerjaan, atau vendor"
               aria-label="Cari kontrak" class="input lg:col-span-2">

        <select name="status" aria-label="Status" class="input input-select">
            <option value="">Semua status</option>
            @foreach (\App\Models\Contract::STATUSES as $option)
                <option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>
            @endforeach
        </select>

        <select name="vendor_id" aria-label="Vendor" class="input input-select">
            <option value="">Semua vendor</option>
            @foreach ($vendors as $vendor)
                <option value="{{ $vendor->id }}" @selected($vendorId === (string) $vendor->id)>
                    {{ $vendor->company_name }}
                </option>
            @endforeach
        </select>

        <select name="payment_method" aria-label="Metode pembayaran" class="input input-select">
            <option value="">Semua metode</option>
            @foreach (\App\Models\Contract::PAYMENT_METHODS as $option)
                <option value="{{ $option }}" @selected($method === $option)>{{ $option }}</option>
            @endforeach
        </select>

        <div class="grid gap-2 min-[400px]:grid-cols-2 sm:col-span-2 lg:col-span-2">
            <label for="contract-end-from" class="grid gap-1 text-xs font-medium text-muted">
                Tanggal berakhir dari
                <input id="contract-end-from" type="date" name="end_from" value="{{ $endFrom }}" class="input min-w-0">
            </label>
            <label for="contract-end-to" class="grid gap-1 text-xs font-medium text-muted">
                Tanggal berakhir sampai
                <input id="contract-end-to" type="date" name="end_to" value="{{ $endTo }}" class="input min-w-0">
            </label>
        </div>

        <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-4">
            <button type="submit" class="btn btn-secondary">Terapkan</button>
            @if ($search !== '' || $status !== '' || $vendorId !== '' || $method !== '' || $endFrom !== '' || $endTo !== '')
                <a href="{{ route('contracts.index') }}" class="text-sm text-muted underline-offset-2 hover:underline">Reset</a>
            @endif
        </div>
    </form>

    @php
        $filterVendor = $vendorId !== '' ? $vendors->firstWhere('id', (int) $vendorId) : null;
        $activeFilters = array_filter([
            $search !== '' ? 'Pencarian: '.$search : null,
            $status !== '' ? 'Status: '.$status : null,
            $filterVendor ? 'Vendor: '.$filterVendor->company_name : null,
            $method !== '' ? 'Metode: '.$method : null,
            $endFrom !== '' ? 'Berakhir dari: '.$endFrom : null,
            $endTo !== '' ? 'Berakhir sampai: '.$endTo : null,
        ]);
    @endphp
    @if ($activeFilters)
        <p class="mb-3 text-sm break-words text-muted">Filter aktif · {{ implode(' · ', $activeFilters) }}</p>
    @endif

    <div class="record-table-shell rounded-xl border border-line bg-surface">
        <table role="table" aria-label="Daftar kontrak" class="record-table text-sm">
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
                    <th scope="col" role="columnheader" class="table-head">Kontrak</th>
                    <th scope="col" role="columnheader" class="table-head">Pekerjaan</th>
                    <th scope="col" role="columnheader" class="table-head">Vendor</th>
                    <th scope="col" role="columnheader" class="table-head">Periode</th>
                    <th scope="col" role="columnheader" class="table-head text-right">Nilai Kontrak</th>
                    <th scope="col" role="columnheader" class="table-head">Status</th>
                </tr>
            </thead>
            <tbody role="rowgroup" class="divide-y divide-line">
                @forelse ($contracts as $contract)
                    <tr role="row" class="transition-colors duration-150 hover:bg-app/60">
                        <td role="cell" data-label="Kontrak">
                            <div>
                                <a href="{{ route('contracts.show', $contract) }}" class="font-medium hover:underline">{{ $contract->po_number }}</a>
                                <p class="mt-0.5 text-xs text-muted">{{ \App\Support\Format::tanggal($contract->contract_date) }}</p>
                            </div>
                        </td>
                        <td role="cell" data-label="Pekerjaan">
                            <a href="{{ route('contracts.show', $contract) }}" class="hover:underline">{{ $contract->work_name }}</a>
                        </td>
                        <td role="cell" data-label="Vendor">{{ $contract->vendor?->company_name ?? '—' }}</td>
                        <td role="cell" data-label="Periode">
                            <div class="text-muted">
                                <p>{{ \App\Support\Format::tanggal($contract->start_date) }}</p>
                                <p class="mt-0.5 text-xs">s.d. {{ \App\Support\Format::tanggal($contract->end_date) }}</p>
                            </div>
                        </td>
                        <td role="cell" class="record-table-value tabular-nums" data-label="Nilai Kontrak">
                            <div>
                                {{ \App\Support\Format::rupiah($contract->contract_value, 2) }}
                                <p class="mt-0.5 text-xs text-muted">{{ $contract->payment_method }}</p>
                            </div>
                        </td>
                        <td role="cell" data-label="Status">
                            <div class="space-y-1">
                                <x-document-status :status="$contract->status" />
                                <a href="{{ route('contracts.show', $contract) }}" class="block text-sm font-medium text-primary hover:underline"
                                   aria-label="Detail kontrak {{ $contract->po_number }}">Detail</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr role="row">
                        <td role="cell" colspan="6" class="px-4 py-12 text-center text-muted">
                            Belum ada kontrak yang cocok dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $contracts->links() }}</div>
@endsection
