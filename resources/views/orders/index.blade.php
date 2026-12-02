@extends('layouts.app')

@section('title', 'Commandes')
@section('header', 'Liste des commandes')
@section('subheader', 'Suivi individuel, statut de livraison, paiements et tickets')

@section('actions')
    <button type="button" onclick="document.getElementById('modal-new-order').classList.remove('hidden')"
            class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs sm:text-sm font-semibold transition cursor-pointer">
        + Commande {{ $nextOrderNumber }}
    </button>
@endsection

@section('content')
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-bold text-slate-900">{{ $orders->count() }} commande(s)</h2>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('orders.index') }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-semibold border {{ $filter === '' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-300' }}">
                    Toutes
                </a>
                <a href="{{ route('orders.index', ['filter' => 'remaining']) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-semibold border {{ $filter === 'remaining' ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-slate-600 border-slate-300' }}">
                    Seulement avec reste
                </a>
                <a href="{{ route('orders.index', ['filter' => 'settled']) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-semibold border {{ $filter === 'settled' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-300' }}">
                    Soldées
                </a>
                <a href="{{ route('orders.index', ['filter' => 'unpaid']) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-semibold border {{ $filter === 'unpaid' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-slate-600 border-slate-300' }}">
                    Non payées
                </a>
            </div>
        </div>

        {{-- Vue Mobile (cartes) --}}
        <div class="md:hidden divide-y divide-slate-100">
            @forelse ($orders as $order)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <a href="{{ route('orders.show', $order) }}" class="font-bold text-slate-900 text-base">
                                Commande {{ $order->order_number }}
                            </a>
                            <div class="text-xs text-slate-500">{{ $order->ordered_at->format('d/m/Y') }}</div>
                        </div>
                        @if ($order->is_settled)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Soldée</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">Reste {{ $order->total_remaining }} bacs</span>
                        @endif
                    </div>

                    <div class="bg-slate-50 rounded-xl p-3 text-xs text-slate-600 space-y-1">
                        @foreach ($order->items as $item)
                            <div class="flex justify-between gap-2">
                                <span><strong>{{ $item->flavor }}</strong> ({{ rtrim(rtrim(number_format($item->kg_per_tub, 2, ',', ' '), '0'), ',') }} kg)</span>
                                <span>
                                    {{ $item->quantity_delivered }}/{{ $item->quantity_ordered }}
                                    @if ($item->quantity_remaining > 0)
                                        <span class="text-rose-600 font-semibold">(reste {{ $item->quantity_remaining }})</span>
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <span class="px-2 py-0.5 rounded-full font-semibold {{ $order->is_paid ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ $order->is_paid ? 'Payée' : 'Non payée' }}
                            </span>
                            @if ($order->is_paid && $order->payment_method_label)
                                <span class="ml-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold">{{ $order->payment_method_label }}</span>
                            @endif
                            @if ($order->amount_fcfa)
                                <span class="ml-1.5 font-semibold text-slate-700">{{ number_format($order->amount_fcfa, 0, ',', ' ') }} FCFA</span>
                            @endif
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('orders.show', $order) }}" class="px-3 py-1.5 rounded-lg bg-sky-600 text-white font-semibold">Gérer / Livrer</a>
                            <a href="{{ route('orders.pdf', $order) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-slate-700 font-medium">PDF</a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">Aucune commande trouvée.</div>
            @endforelse
        </div>

        {{-- Vue Desktop (tableau) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">N° Commande</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Contenu (saveurs)</th>
                        <th class="px-4 py-3 text-center">Commandés</th>
                        <th class="px-4 py-3 text-center">Livrés</th>
                        <th class="px-4 py-3 text-center">Statut</th>
                        <th class="px-4 py-3">Paiement / Ticket</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($orders as $order)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-bold text-slate-900">
                                <a href="{{ route('orders.show', $order) }}" class="hover:text-sky-600">
                                    Commande {{ $order->order_number }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $order->ordered_at->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                @foreach ($order->items as $item)
                                    <div>
                                        <span class="font-semibold text-slate-800">{{ $item->flavor }}</span>
                                        ({{ rtrim(rtrim(number_format($item->kg_per_tub, 2, ',', ' '), '0'), ',') }} kg) :
                                        {{ $item->quantity_delivered }}/{{ $item->quantity_ordered }}
                                        @if ($item->quantity_remaining > 0)
                                            <span class="text-rose-600 font-semibold">(reste {{ $item->quantity_remaining }})</span>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                            <td class="px-4 py-3 text-center font-semibold">{{ $order->total_ordered }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-emerald-700">{{ $order->total_delivered }}</td>
                            <td class="px-4 py-3 text-center">
                                @if ($order->is_settled)
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                        Soldée
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">
                                        Reste {{ $order->total_remaining }} bacs
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if ($order->is_paid)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-semibold">Payée</span>
                                    @if ($order->payment_method_label)
                                        <span class="ml-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold">{{ $order->payment_method_label }}</span>
                                    @endif
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">Non payée</span>
                                @endif
                                @if ($order->amount_fcfa)
                                    <div class="text-slate-700 font-semibold mt-0.5">{{ number_format($order->amount_fcfa, 0, ',', ' ') }} FCFA</div>
                                @endif
                                @if ($order->ticket_number)
                                    <div class="text-slate-400 font-mono">Ticket {{ $order->ticket_number }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('orders.show', $order) }}"
                                   class="px-3 py-1.5 rounded-lg bg-sky-50 text-sky-700 hover:bg-sky-100 text-xs font-semibold">
                                    Gérer / Livrer
                                </a>
                                <a href="{{ route('orders.pdf', $order) }}"
                                   class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">
                                    PDF
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-slate-500">Aucune commande trouvée.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('orders._new_order_modal')
@endsection
