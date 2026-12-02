@extends('layouts.app')

@section('title', 'Tableau de bord')
@section('header', 'Tableau de bord — Choco-Latte')
@section('subheader', 'Vue synthétique des bacs commandés, livrés, restants et bacs vides')

@section('actions')
    <a href="{{ route('export.pdf') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700 transition">
        Export PDF
    </a>
    <button type="button" onclick="document.getElementById('modal-new-order').classList.remove('hidden')"
            class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold transition cursor-pointer">
        + Commande {{ $nextOrderNumber }}
    </button>
@endsection

@section('content')
    {{-- KPIs synthétiques --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Commandés</div>
            <div class="text-2xl font-bold text-slate-900 mt-2">{{ $totalOrdered }} bacs</div>
            <div class="text-xs text-slate-500 mt-1">{{ $unpaidOrdersCount }} commande(s) non payée(s)</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Livrés</div>
            <div class="text-2xl font-bold text-emerald-600 mt-2">{{ $totalDelivered }} bacs</div>
            <div class="text-xs text-slate-500 mt-1">{{ $progressPercent }}% du total commandé</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Reste à livrer</div>
            <div class="text-2xl font-bold text-rose-600 mt-2">{{ $totalRemaining }} bacs</div>
            <div class="text-xs text-slate-500 mt-1">{{ $pendingOrders->count() }} commande(s) en cours</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Bacs vides chez client</div>
            <div class="text-2xl font-bold text-amber-600 mt-2">{{ $emptyTubsAtClient }} bacs</div>
            <div class="text-xs text-slate-500 mt-1">
                <a href="{{ route('returns.index') }}" class="text-sky-600 hover:underline">{{ $totalEmptyReturned }} rendu(s)</a>
            </div>
        </div>
    </div>

    {{-- Barre de progression globale --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="flex items-center justify-between text-sm mb-2">
            <span class="font-semibold text-slate-800">Avancement global des livraisons</span>
            <span class="font-bold text-slate-900">{{ $totalDelivered }} / {{ $totalOrdered }} bacs ({{ $progressPercent }}%)</span>
        </div>
        <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
            <div class="h-full bg-emerald-500 rounded-full transition-all" style="width: {{ $progressPercent }}%"></div>
        </div>
    </div>

    {{-- 2 colonnes : À livrer + À préparer / Dernières livraisons --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Commandes en cours --}}
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="font-bold text-slate-900">Commandes à solder ({{ $pendingOrders->count() }})</h2>
                <a href="{{ route('orders.index') }}" class="text-xs font-semibold text-sky-600 hover:underline">
                    Toutes les commandes →
                </a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($pendingOrders as $order)
                    <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/70">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('orders.show', $order) }}" class="font-bold text-slate-900 hover:text-sky-600">
                                    Commande {{ $order->order_number }}
                                </a>
                                <span class="text-xs text-slate-400">{{ $order->ordered_at->format('d/m/Y') }}</span>
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5 truncate">
                                {{ $order->total_delivered }}/{{ $order->total_ordered }} bacs livrés
                                • {{ $order->is_paid ? 'Payée' : 'Non payée' }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">
                                Reste {{ $order->total_remaining }}
                            </span>
                            <a href="{{ route('orders.show', $order) }}"
                               class="px-3 py-1.5 rounded-lg bg-sky-50 text-sky-700 hover:bg-sky-100 text-xs font-semibold">
                                Livrer
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-emerald-700">
                        Toutes les commandes sont soldées !
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Saveurs à préparer + Dernières livraisons --}}
        <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="font-bold text-slate-900">À préparer par saveur</h2>
                    <a href="{{ route('orders.flavors') }}" class="text-xs font-semibold text-sky-600 hover:underline">
                        Vue détaillée →
                    </a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($remainingByFlavor as $row)
                        <div class="px-5 py-3 flex items-center justify-between">
                            <div>
                                <span class="font-semibold text-slate-900 text-sm">{{ $row['flavor'] }}</span>
                                <span class="text-xs text-slate-500 ml-1">({{ rtrim(rtrim(number_format($row['kg_per_tub'], 2, ',', ' '), '0'), ',') }} kg)</span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-xs">
                                Reste {{ $row['remaining'] }}
                            </span>
                        </div>
                    @empty
                        <div class="px-5 py-6 text-center text-sm text-slate-500">Aucun bac en attente.</div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="font-bold text-slate-900">Dernières livraisons</h2>
                    <a href="{{ route('deliveries.index') }}" class="text-xs font-semibold text-sky-600 hover:underline">
                        Historique complet →
                    </a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($recentDeliveries as $del)
                        <div class="px-5 py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('orders.show', $del->tub_order_id) }}" class="font-semibold text-slate-900 hover:text-sky-600 text-sm">
                                    Commande {{ $del->order?->order_number }}
                                </a>
                                <div class="text-xs text-slate-500">{{ $del->delivered_at->format('d/m/Y') }}</div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-xs font-semibold shrink-0">
                                +{{ $del->total_quantity }} bac(s)
                            </span>
                        </div>
                    @empty
                        <div class="px-5 py-6 text-center text-sm text-slate-500">Aucune livraison enregistrée.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @include('orders._new_order_modal')
@endsection
