<?php

namespace App\Http\Controllers;

use App\Models\EmptyTubReturn;
use App\Models\TubDeliveryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmptyTubReturnController extends Controller
{
    public function index(): View
    {
        $returns = EmptyTubReturn::with('user')
            ->orderByDesc('returned_at')
            ->orderByDesc('id')
            ->paginate(20);

        $totalDelivered = (int) TubDeliveryItem::sum('quantity_delivered');
        $totalReturned = (int) EmptyTubReturn::sum('quantity_returned');
        $stillWithClient = max(0, $totalDelivered - $totalReturned);

        return view('returns.index', compact(
            'returns',
            'totalDelivered',
            'totalReturned',
            'stillWithClient'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_name' => ['nullable', 'string', 'max:120'],
            'returned_at' => ['required', 'date'],
            'quantity_returned' => ['required', 'integer', 'min:1'],
            'kg_per_tub' => ['nullable', 'numeric', 'min:0.5', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        EmptyTubReturn::create([
            'client_name' => ($validated['client_name'] ?? null) ?: 'Choco-Latte',
            'returned_at' => $validated['returned_at'],
            'quantity_returned' => (int) $validated['quantity_returned'],
            'kg_per_tub' => $validated['kg_per_tub'] ?? null,
            'notes' => ($validated['notes'] ?? null) ?: null,
            'user_id' => $request->user()?->id,
        ]);

        return redirect()
            ->route('returns.index')
            ->with('success', 'Retour de bacs vides enregistré.');
    }

    public function destroy(EmptyTubReturn $tubReturn): RedirectResponse
    {
        $tubReturn->delete();

        return redirect()
            ->route('returns.index')
            ->with('success', 'Retour supprimé.');
    }
}
