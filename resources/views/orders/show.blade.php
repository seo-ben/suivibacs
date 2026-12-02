@extends('layouts.app')

@section('title', "Commande {$order->order_number}")
@section('header', "Commande {$order->order_number} — {$order->client_name}")
@section('subheader')
    Date : {{ $order->ordered_at->format('d/m/Y') }}
    • {{ $order->is_settled ? 'Soldée' : "Reste {$order->total_remaining} bac(s)" }}
@endsection

@section('actions')
    <a href="{{ route('orders.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700">
        ← Retour aux commandes
    </a>
    <a href="{{ route('orders.pdf', $order) }}" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold">
        Exporter PDF (Signatures)
    </a>
@endsection

@section('content')
    {{-- Résumé --}}
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase text-slate-400">Commandés</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $order->total_ordered }} bacs</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase text-slate-400">Livrés</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $order->total_delivered }} bacs</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase text-slate-400">Reste à livrer</div>
            <div class="text-2xl font-bold {{ $order->total_remaining > 0 ? 'text-rose-600' : 'text-emerald-600' }} mt-1">
                {{ $order->total_remaining }} bacs
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase text-slate-400">Statut paiement</div>
            <div class="text-lg font-bold mt-1 {{ $order->is_paid ? 'text-emerald-600' : 'text-amber-600' }}">
                {{ $order->is_paid ? 'Payée' : 'Non payée' }}
            </div>
            @if ($order->is_paid && $order->payment_method_label)
                <div class="text-xs font-semibold text-slate-700">{{ $order->payment_method_label }}</div>
            @endif
            @if ($order->amount_fcfa)
                <div class="text-xs text-slate-500">{{ number_format($order->amount_fcfa, 0, ',', ' ') }} FCFA</div>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Enregistrer une livraison partielle ou totale --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-bold text-slate-900">Détail des saveurs & Nouvelle livraison</h2>
                <p class="text-xs text-slate-500 mt-0.5">Une livraison supérieure au reste est automatiquement refusée.</p>
            </div>

            <form method="POST" action="{{ route('orders.deliver', $order) }}">
                @csrf
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Saveur</th>
                                <th class="px-4 py-3 text-center">Poids</th>
                                <th class="px-4 py-3 text-center">Commandé</th>
                                <th class="px-4 py-3 text-center">Livré</th>
                                <th class="px-4 py-3 text-center">Reste</th>
                                <th class="px-4 py-3 text-center w-32">À livrer</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-slate-900">{{ $item->flavor }}</td>
                                    <td class="px-4 py-3 text-center text-slate-500">{{ rtrim(rtrim(number_format($item->kg_per_tub, 2, ',', ' '), '0'), ',') }} kg</td>
                                    <td class="px-4 py-3 text-center font-medium">{{ $item->quantity_ordered }}</td>
                                    <td class="px-4 py-3 text-center font-medium text-emerald-700">{{ $item->quantity_delivered }}</td>
                                    <td class="px-4 py-3 text-center font-bold {{ $item->quantity_remaining > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                        {{ $item->quantity_remaining }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if ($item->quantity_remaining > 0)
                                            <input type="number" min="0" max="{{ $item->quantity_remaining }}"
                                                   name="quantities[{{ $item->id }}]" value="0"
                                                   class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-center text-sm">
                                        @else
                                            <span class="text-xs text-emerald-600 font-semibold">Soldé</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($order->total_remaining > 0)
                    <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-end gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Date de livraison *</label>
                            <input type="date" name="delivered_at" value="{{ date('Y-m-d') }}" required
                                   class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        </div>
                        <div class="flex-1 min-w-[200px]">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Note de livraison</label>
                            <input type="text" name="notes" placeholder="Ex: Livré par chauffeur..."
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        </div>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold cursor-pointer">
                            Enregistrer la livraison
                        </button>
                    </div>
                @endif
            </form>
        </div>

        {{-- Paiement & Ticket --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
            <h2 class="font-bold text-slate-900">Paiement & Ticket</h2>
            <form method="POST" action="{{ route('orders.payment', $order) }}" class="space-y-3">
                @csrf
                @method('PUT')
                <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="is_paid" value="1" @checked($order->is_paid) class="rounded border-slate-300 text-sky-600">
                    Commande payée
                </label>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Mode de paiement</label>
                    <select name="payment_method" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="">— Non précisé —</option>
                        @foreach (\App\Models\TubOrder::PAYMENT_METHODS as $key => $label)
                            <option value="{{ $key }}" @selected($order->payment_method === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Montant (FCFA)</label>
                    <input type="number" min="0" step="1" name="amount_fcfa" value="{{ $order->amount_fcfa }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">N° Ticket</label>
                    <input type="text" name="ticket_number" value="{{ $order->ticket_number }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="w-full py-2 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">
                    Mettre à jour le paiement
                </button>
            </form>
        </div>
    </div>

    {{-- Historique des livraisons --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 font-bold text-slate-900">
            Historique des livraisons ({{ $order->deliveries->count() }})
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($order->deliveries as $delivery)
                <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="font-semibold text-slate-900">
                            Livraison du {{ $delivery->delivered_at->format('d/m/Y') }}
                            <span class="text-xs font-normal text-slate-500">({{ $delivery->total_quantity }} bacs)</span>
                        </div>
                        <div class="text-xs text-slate-600 mt-1">
                            @foreach ($delivery->items as $dItem)
                                <span class="inline-block mr-3">
                                    • <strong>{{ $dItem->orderItem?->flavor }}</strong> : {{ $dItem->quantity_delivered }} bac(s)
                                </span>
                            @endforeach
                        </div>
                        @if ($delivery->notes)
                            <div class="text-xs text-slate-400 mt-1">{{ $delivery->notes }}</div>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('deliveries.destroy', $delivery) }}" onsubmit="return confirm('Annuler cette livraison ? Le reste sera recalculé.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">
                            Annuler / Supprimer
                        </button>
                    </form>
                </div>
            @empty
                <div class="px-5 py-8 text-center text-sm text-slate-500">
                    Aucune livraison enregistrée pour cette commande.
                </div>
            @endforelse
        </div>
    </div>
@endsection
