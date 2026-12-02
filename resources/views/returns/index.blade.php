@extends('layouts.app')

@section('title', 'Bacs vides rendus')
@section('header', 'Suivi des bacs vides rendus')
@section('subheader', 'Contrôle des bacs vides restitués par Choco-Latte')

@section('content')
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold uppercase text-slate-400">Total bacs livrés</div>
            <div class="text-2xl font-bold text-slate-900 mt-2">{{ $totalDelivered }} bacs</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold uppercase text-slate-400">Bacs vides rendus</div>
            <div class="text-2xl font-bold text-emerald-600 mt-2">{{ $totalReturned }} bacs</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold uppercase text-slate-400">Bacs encore chez le client</div>
            <div class="text-2xl font-bold text-amber-600 mt-2">{{ $stillWithClient }} bacs</div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-900 mb-3">Enregistrer un retour de bacs vides</h2>
        <form method="POST" action="{{ route('returns.store') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Client</label>
                <input type="text" name="client_name" value="Choco-Latte" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Date de retour *</label>
                <input type="date" name="returned_at" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Nombre de bacs *</label>
                <input type="number" min="1" name="quantity_returned" value="1" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Observation</label>
                <input type="text" name="notes" placeholder="Ex: Bacs 3 kg propres" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold cursor-pointer">
                Enregistrer
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Client</th>
                        <th class="px-4 py-3 text-center">Bacs rendus</th>
                        <th class="px-4 py-3">Notes</th>
                        <th class="px-4 py-3">Saisi par</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($returns as $ret)
                        <tr>
                            <td class="px-4 py-3 text-slate-600">{{ $ret->returned_at->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $ret->client_name }}</td>
                            <td class="px-4 py-3 text-center font-bold text-emerald-700">{{ $ret->quantity_returned }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $ret->notes ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ $ret->user?->name ?? 'Système' }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('returns.destroy', $ret) }}" onsubmit="return confirm('Supprimer ce retour ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">
                                        Supprimer
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">Aucun retour enregistré pour le moment.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($returns->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">{{ $returns->links() }}</div>
        @endif
    </div>
@endsection
