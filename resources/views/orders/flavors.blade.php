@extends('layouts.app')

@section('title', 'Reste par saveur')
@section('header', 'Reste par saveur')
@section('subheader')
    Cumul toutes commandes confondues • <strong class="text-rose-600">{{ $totalRemaining }} bac(s) restant(s)</strong>
@endsection

@section('content')
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        {{-- Vue Mobile --}}
        <div class="md:hidden divide-y divide-slate-100">
            @forelse ($flavors as $row)
                <div class="p-4 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-slate-900">{{ $row['flavor'] }}</div>
                            <div class="text-xs text-slate-500">
                                {{ rtrim(rtrim(number_format($row['kg_per_tub'], 2, ',', ' '), '0'), ',') }} kg • Commandés : {{ $row['ordered'] }} • Livrés : {{ $row['delivered'] }}
                            </div>
                        </div>
                        @if ($row['remaining'] > 0)
                            <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-xs shrink-0">Reste {{ $row['remaining'] }}</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-semibold text-xs shrink-0">Soldé</span>
                        @endif
                    </div>
                    @if (count($row['orders']) > 0)
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($row['orders'] as $ord)
                                <a href="{{ route('orders.show', $ord['id']) }}" class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 text-xs font-semibold">
                                    Cmd {{ $ord['order_number'] }} ({{ $ord['remaining'] }})
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">Aucune saveur enregistrée.</div>
            @endforelse
        </div>

        {{-- Vue Desktop --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Saveur</th>
                        <th class="px-4 py-3 text-center">Poids / bac</th>
                        <th class="px-4 py-3 text-center">Commandés</th>
                        <th class="px-4 py-3 text-center">Livrés</th>
                        <th class="px-4 py-3 text-center">Reste à livrer</th>
                        <th class="px-4 py-3">Commandes concernées</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($flavors as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $row['flavor'] }}</td>
                            <td class="px-4 py-3 text-center text-slate-600">{{ rtrim(rtrim(number_format($row['kg_per_tub'], 2, ',', ' '), '0'), ',') }} kg</td>
                            <td class="px-4 py-3 text-center font-medium">{{ $row['ordered'] }}</td>
                            <td class="px-4 py-3 text-center font-medium text-emerald-700">{{ $row['delivered'] }}</td>
                            <td class="px-4 py-3 text-center">
                                @if ($row['remaining'] > 0)
                                    <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-xs">
                                        Reste {{ $row['remaining'] }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-semibold text-xs">
                                        Soldé
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($row['orders'] as $ord)
                                        <a href="{{ route('orders.show', $ord['id']) }}"
                                           class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 hover:bg-sky-100 text-xs font-semibold">
                                            Cmd {{ $ord['order_number'] }} ({{ $ord['remaining'] }})
                                        </a>
                                    @empty
                                        <span class="text-xs text-slate-400">—</span>
                                    @endforelse
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">Aucune saveur enregistrée.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
