<nav class="space-y-1 p-3" aria-label="Navigasi utama">
    <a href="{{ route('dashboard') }}"
       @if (request()->routeIs('dashboard')) aria-current="page" @endif
       class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 ease-out {{ request()->routeIs('dashboard') ? 'bg-primary/10 text-primary' : 'text-muted hover:bg-app hover:text-ink' }}">
        Dashboard
    </a>

    <a href="{{ route('purchase-requests.index') }}"
       @if (request()->routeIs('purchase-requests.*')) aria-current="page" @endif
       class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 ease-out {{ request()->routeIs('purchase-requests.*') ? 'bg-primary/10 text-primary' : 'text-muted hover:bg-app hover:text-ink' }}">
        Purchase Requisition
    </a>

    <a href="{{ route('rab.index') }}"
       @if (request()->routeIs('rab.*')) aria-current="page" @endif
       class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 ease-out {{ request()->routeIs('rab.*') ? 'bg-primary/10 text-primary' : 'text-muted hover:bg-app hover:text-ink' }}">
        RAB
    </a>

    <a href="{{ route('contracts.index') }}"
       @if (request()->routeIs('contracts.*')) aria-current="page" @endif
       class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 ease-out {{ request()->routeIs('contracts.*') ? 'bg-primary/10 text-primary' : 'text-muted hover:bg-app hover:text-ink' }}">
        Kontrak
    </a>

    <a href="{{ route('lhstp.index') }}"
       @if (request()->routeIs('lhstp.*')) aria-current="page" @endif
       class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 ease-out {{ request()->routeIs('lhstp.*') ? 'bg-primary/10 text-primary' : 'text-muted hover:bg-app hover:text-ink' }}">
        LHSTP
    </a>

    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wide text-muted">Master Data</p>

    <a href="{{ route('master.vendors.index') }}"
       @if (request()->routeIs('master.vendors.*')) aria-current="page" @endif
       class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 ease-out {{ request()->routeIs('master.vendors.*') ? 'bg-primary/10 text-primary' : 'text-muted hover:bg-app hover:text-ink' }}">
        Vendor
    </a>

    <a href="{{ route('master.units.index') }}"
       @if (request()->routeIs('master.units.*')) aria-current="page" @endif
       class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 ease-out {{ request()->routeIs('master.units.*') ? 'bg-primary/10 text-primary' : 'text-muted hover:bg-app hover:text-ink' }}">
        Satuan
    </a>

    <a href="{{ route('master.departments.index') }}"
       @if (request()->routeIs('master.departments.*')) aria-current="page" @endif
       class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 ease-out {{ request()->routeIs('master.departments.*') ? 'bg-primary/10 text-primary' : 'text-muted hover:bg-app hover:text-ink' }}">
        Departemen
    </a>

    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wide text-muted">Lainnya</p>

    <a href="{{ route('recycle-bin.index') }}"
       @if (request()->routeIs('recycle-bin.*')) aria-current="page" @endif
       class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 ease-out {{ request()->routeIs('recycle-bin.*') ? 'bg-primary/10 text-primary' : 'text-muted hover:bg-app hover:text-ink' }}">
        Recycle Bin
    </a>

    <a href="{{ route('activity.index') }}"
       @if (request()->routeIs('activity.*')) aria-current="page" @endif
       class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150 ease-out {{ request()->routeIs('activity.*') ? 'bg-primary/10 text-primary' : 'text-muted hover:bg-app hover:text-ink' }}">
        Riwayat Aktivitas
    </a>
</nav>
