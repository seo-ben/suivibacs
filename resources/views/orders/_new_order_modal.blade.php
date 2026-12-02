<div id="modal-new-order" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl my-8">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-slate-900">Nouvelle commande {{ $nextOrderNumber }}</h3>
            <button type="button" onclick="document.getElementById('modal-new-order').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
        </div>

        <form method="POST" action="{{ route('orders.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Client</label>
                    <input type="text" name="client_name" value="Choco-Latte" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Date de commande *</label>
                    <input type="date" name="ordered_at" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">N° Ticket</label>
                    <input type="text" name="ticket_number" placeholder="Ex: 125100" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Montant (FCFA)</label>
                    <input type="number" min="0" step="1" name="amount_fcfa" placeholder="Ex: 156000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex items-end pb-2">
                    <label class="flex items-center gap-2 text-sm text-slate-700 font-medium">
                        <input type="checkbox" name="is_paid" value="1" class="rounded border-slate-300 text-sky-600">
                        Commande payée
                    </label>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Mode de paiement</label>
                    <select name="payment_method" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="">— Non précisé —</option>
                        @foreach (\App\Models\TubOrder::PAYMENT_METHODS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Notes</label>
                    <input type="text" name="notes" placeholder="Optionnel" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <span class="text-xs font-bold uppercase text-slate-600">Saveurs commandées</span>
                    <button type="button" onclick="addOrderLine()" class="px-3 py-1 rounded-lg bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                        + Ajouter une saveur
                    </button>
                </div>
                <table class="w-full text-sm">
                    <thead class="text-xs text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Saveur *</th>
                            <th class="px-3 py-2 text-left w-28">Nb bacs *</th>
                            <th class="px-3 py-2 text-left w-28">Kg / bac *</th>
                            <th class="px-3 py-2 w-10"></th>
                        </tr>
                    </thead>
                    <tbody id="order-lines" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-new-order').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-sm cursor-pointer">Annuler</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold cursor-pointer">
                    Enregistrer la commande
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    let orderLineIndex = 0;

    function addOrderLine() {
        const idx = orderLineIndex++;
        const tbody = document.getElementById('order-lines');
        if (!tbody) return;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="px-3 py-2">
                <input type="text" name="items[${idx}][flavor]" required placeholder="Ex: Vanille, Chocolat, Oréo, Lotus..."
                       class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
            </td>
            <td class="px-3 py-2">
                <input type="number" min="1" name="items[${idx}][quantity_ordered]" value="1" required
                       class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
            </td>
            <td class="px-3 py-2">
                <select name="items[${idx}][kg_per_tub]" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm bg-white">
                    <option value="3">3 kg</option>
                    <option value="2">2 kg</option>
                    <option value="5">5 kg</option>
                    <option value="1">1 kg</option>
                </select>
            </td>
            <td class="px-3 py-2 text-center">
                <button type="button" onclick="removeOrderLine(this)" class="text-rose-600 font-bold text-xs cursor-pointer">✕</button>
            </td>
        `;
        tbody.appendChild(tr);
    }

    function removeOrderLine(btn) {
        const tbody = document.getElementById('order-lines');
        if (!tbody || tbody.children.length <= 1) return;
        btn.closest('tr').remove();
    }

    document.addEventListener('DOMContentLoaded', () => addOrderLine());
</script>
@endpush
