<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Suivi des Bacs') — Choco-Latte</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    <div class="min-h-screen md:h-screen md:overflow-hidden flex flex-col md:flex-row">
        {{-- Backdrop mobile --}}
        <div id="mobile-backdrop" onclick="toggleMobileMenu(false)" class="hidden fixed inset-0 z-40 bg-slate-900/60 md:hidden"></div>

        {{-- Sidebar --}}
        <aside id="mobile-sidebar"
               class="fixed inset-y-0 left-0 z-50 w-72 -translate-x-full transition-transform duration-200 md:static md:translate-x-0 md:w-64 bg-slate-900 text-slate-100 flex flex-col shrink-0 md:h-screen">
            <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('favicon.svg') }}" alt="Logo SuiviBacs" class="w-9 h-9 rounded-xl shadow-sm shrink-0">
                    <div>
                        <div class="font-bold text-base tracking-tight leading-none">SuiviBacs</div>
                        <div class="text-xs text-slate-400 mt-1">Choco-Latte • SQLite</div>
                    </div>
                </div>
                <button type="button" onclick="toggleMobileMenu(false)" class="md:hidden text-slate-400 hover:text-white p-1.5 rounded-lg cursor-pointer" aria-label="Fermer le menu">
                    ✕
                </button>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1 text-sm font-medium overflow-y-auto">
                <div class="px-3 pt-1 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500">Pilotage</div>
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('dashboard') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>Tableau de bord</span>
                </a>
                <a href="{{ route('orders.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('orders.index', 'orders.show') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>Commandes</span>
                </a>
                <a href="{{ route('orders.flavors') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('orders.flavors') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>Reste par saveur</span>
                </a>
                <a href="{{ route('deliveries.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('deliveries.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>Livraisons</span>
                </a>
                <a href="{{ route('returns.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('returns.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>Bacs vides rendus</span>
                </a>

                <div class="px-3 pt-4 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500">Documents</div>
                <a href="{{ route('export.pdf') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition">
                    <span>Export PDF (Signatures)</span>
                </a>
                <a href="{{ route('export.json') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition">
                    <span>Sauvegarde .JSON</span>
                </a>
            </nav>

            <div class="p-4 border-t border-slate-800 text-xs text-slate-400">
                <div class="font-medium text-slate-200 truncate">{{ auth()->user()->name }}</div>
                <div class="truncate mb-3">{{ auth()->user()->email }}</div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full py-2 px-3 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-medium transition cursor-pointer">
                        Déconnexion
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main content --}}
        <div class="flex-1 flex flex-col min-w-0 md:h-screen md:overflow-hidden">
            <header class="sticky top-0 z-30 md:static bg-white border-b border-slate-200 px-4 sm:px-6 py-3 sm:py-4 flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" onclick="toggleMobileMenu(true)"
                            class="md:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 shrink-0 cursor-pointer"
                            aria-label="Ouvrir le menu">
                        ☰
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-lg sm:text-xl font-bold text-slate-900 truncate">@yield('header', 'Suivi des bacs')</h1>
                        @hasSection('subheader')
                            <p class="text-xs sm:text-sm text-slate-500 mt-0.5 truncate">@yield('subheader')</p>
                        @endif
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @yield('actions')
                </div>
            </header>

            <main class="flex-1 md:overflow-y-auto p-4 sm:p-6 space-y-5 sm:space-y-6">
                @if ($errors->any())
                    <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
                        <div class="font-semibold mb-1">Erreurs :</div>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @if (session('success'))
        <div id="toast-success"
             role="status"
             class="fixed top-4 left-4 right-4 sm:left-auto sm:top-5 sm:right-5 z-50 sm:max-w-sm bg-white border border-emerald-200 shadow-lg rounded-2xl px-4 py-3.5 flex items-start gap-3 transition-all duration-300">
            <div class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 text-xs font-bold">
                ✓
            </div>
            <div class="flex-1 text-sm font-medium text-slate-800">
                {{ session('success') }}
            </div>
            <button type="button" onclick="dismissSuccessToast()"
                    class="text-slate-400 hover:text-slate-600 text-xs font-bold cursor-pointer shrink-0">
                ✕
            </button>
        </div>
        <script>
            function dismissSuccessToast() {
                const toast = document.getElementById('toast-success');
                if (!toast) return;
                toast.classList.add('opacity-0', 'translate-y-2');
                setTimeout(() => toast.remove(), 300);
            }
            setTimeout(dismissSuccessToast, 4000);
        </script>
    @endif

    <script>
        function toggleMobileMenu(open) {
            const sidebar = document.getElementById('mobile-sidebar');
            const backdrop = document.getElementById('mobile-backdrop');
            if (!sidebar || !backdrop) return;
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }
    </script>

    @stack('scripts')
</body>
</html>
