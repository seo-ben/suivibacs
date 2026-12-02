@extends('layouts.app')

@section('title', 'Historique des livraisons')
@section('header', 'Historique des livraisons')
@section('subheader', 'Toutes les livraisons partielles et complètes enregistrées')

@section('content')
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        {{-- Vue Mobile --}}
        <div class="md:hidden divide-y divide-slate-100">
            @forelse ($deliveries as $delivery)
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <a href="{{ route('orders.show', $delivery->tub_order_id) }}" class="font-bold text-slate-900">
                                Commande {{ $delivery->order?->order_number }}
                            </a>
                            <div class="text-xs text-slate-500">{{ $delivery->delivered_at->format('d/m/Y') }}</div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold">
                            +{{ $delivery->total_quantity }} bacs
                        </span>
                    </div>
                    <div class="text-xs text-slate-600 space-y-0.5">
                        @foreach ($delivery->items as $dItem)
                            <div>• <strong>{{ $dItem->orderItem?->flavor }}</strong> : {{ $dItem->quantity_delivered }} bac(s)</div>
                        @endforeach
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-1 text-xs">
                        <span class="text-slate-400">{{ $delivery->notes ?? '' }}</span>
                        <form method="POST" action="{{ route('deliveries.destroy', $delivery) }}" onsubmit="return confirm('Annuler cette livraison ? Le reste sera recalculé.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 font-semibold cursor-pointer">
                                Annuler
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">Aucune livraison enregistrée.</div>
            @endforelse
        </div>

        {{-- Vue Desktop --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Commande</th>
                        <th class="px-4 py-3">Détail livré</th>
                        <th class="px-4 py-3 text-center">Total bacs</th>
                        <th class="px-4 py-3">Notes</th>
                        <th class="px-4 py-3">Saisi par</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($deliveries as $delivery)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $delivery->delivered_at->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 font-bold text-slate-900">
                                <a href="{{ route('orders.show', $delivery->tub_order_id) }}" class="hover:text-sky-600">
                                    Commande {{ $delivery->order?->order_number }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                @foreach ($delivery->items as $dItem)
                                    <div>• <strong>{{ $dItem->orderItem?->flavor }}</strong> : {{ $dItem->quantity_delivered }} bac(s)</div>
                                @endforeach
                            </td>
                            <td class="px-4 py-3 text-center font-bold text-emerald-700">{{ $delivery->total_quantity }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $delivery->notes ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ $delivery->user?->name ?? 'Système' }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('deliveries.destroy', $delivery) }}" onsubmit="return confirm('Annuler cette livraison ? Le reste sera recalculé.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">
                                        Annuler
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-500">Aucune livraison enregistrée.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($deliveries->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">{{ $deliveries->links() }}</div>
        @endif
    </div>
@endsection
