<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-app text-ink antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:font-medium">
        Lewati ke konten
    </a>

    <div class="min-h-full">
        <aside class="fixed inset-y-0 left-0 hidden w-60 overflow-y-auto border-r border-line bg-surface lg:block">
            <div class="flex h-16 items-center border-b border-line px-5">
                <span class="text-lg font-semibold tracking-tight text-primary">ITMS One</span>
            </div>
            @include('layouts._navigation')
        </aside>

        <div class="lg:pl-60">
            <header class="flex h-16 items-center justify-between gap-2 border-b border-line bg-surface px-4 sm:px-5">
                <div class="flex min-w-0 items-center gap-3">
                    <details class="relative shrink-0 lg:hidden">
                        <summary class="btn btn-secondary cursor-pointer list-none">Menu</summary>
                        <div class="absolute top-full left-0 z-30 mt-2 max-h-[75dvh] w-64 max-w-[calc(100vw-2rem)] overflow-y-auto rounded-xl border border-line bg-surface shadow-lg">
                            @include('layouts._navigation')
                        </div>
                    </details>
                    <h1 class="truncate text-base font-semibold tracking-tight sm:text-xl">@yield('title', 'Dashboard')</h1>
                </div>
                <div class="flex shrink-0 items-center gap-4">
                    <span class="hidden text-sm text-muted sm:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-lg border border-line px-3 py-1.5 text-sm font-medium transition-[background-color,transform] duration-150 ease-out hover:bg-app active:scale-[0.97]">
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <main id="main" class="mx-auto max-w-6xl px-8 py-5">
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
