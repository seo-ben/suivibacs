<?php

namespace App\Http\Controllers;

use App\Models\EmptyTubReturn;
use App\Models\TubDelivery;
use App\Models\TubDeliveryItem;
use App\Models\TubOrder;
use App\Models\TubOrderItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TubOrderController extends Controller
{
    public function dashboard(): View
    {
        $allOrders = TubOrder::with(['items.deliveryItems', 'deliveries'])
            ->orderByDesc('order_number')
            ->get();

        $totalOrdered = $allOrders->sum(fn (TubOrder $o) => $o->total_ordered);
        $totalDelivered = $allOrders->sum(fn (TubOrder $o) => $o->total_delivered);
        $totalRemaining = max(0, $totalOrdered - $totalDelivered);
        $progressPercent = $totalOrdered > 0 ? (int) round(($totalDelivered / $totalOrdered) * 100) : 100;

        $totalEmptyReturned = (int) EmptyTubReturn::sum('quantity_returned');
        $emptyTubsAtClient = max(0, $totalDelivered - $totalEmptyReturned);

        $pendingOrders = $allOrders->filter(fn (TubOrder $o) => $o->total_remaining > 0)->values();
        $unpaidOrdersCount = $allOrders->where('is_paid', false)->count();
        $remainingByFlavor = $this->computeRemainingByFlavor($allOrders);

        $recentDeliveries = TubDelivery::with(['order', 'items.orderItem'])
            ->orderByDesc('delivered_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $nextOrderNumber = ((int) TubOrder::max('order_number')) + 1;

        return view('dashboard', compact(
            'totalOrdered',
            'totalDelivered',
            'totalRemaining',
            'progressPercent',
            'totalEmptyReturned',
            'emptyTubsAtClient',
            'pendingOrders',
            'unpaidOrdersCount',
            'remainingByFlavor',
            'recentDeliveries',
            'nextOrderNumber'
        ));
    }

    public function index(Request $request): View
    {
        $filter = $request->string('filter')->toString();
        if ($request->boolean('only_remaining')) {
            $filter = 'remaining';
        }

        $allOrders = TubOrder::with(['items.deliveryItems', 'deliveries.items', 'user'])
            ->orderByDesc('order_number')
            ->get();

        $orders = match ($filter) {
            'remaining' => $allOrders->filter(fn (TubOrder $o) => $o->total_remaining > 0)->values(),
            'settled' => $allOrders->filter(fn (TubOrder $o) => $o->is_settled)->values(),
            'unpaid' => $allOrders->filter(fn (TubOrder $o) => !$o->is_paid)->values(),
            default => $allOrders,
        };

        $nextOrderNumber = ((int) TubOrder::max('order_number')) + 1;

        return view('orders.index', compact('orders', 'filter', 'nextOrderNumber'));
    }

    public function flavors(): View
    {
        $allOrders = TubOrder::with(['items.deliveryItems'])->orderBy('order_number')->get();
        $flavors = $this->computeRemainingByFlavor($allOrders, includeSettled: true);
        $totalRemaining = $flavors->sum('remaining');

        return view('orders.flavors', compact('flavors', 'totalRemaining'));
    }

    public function deliveries(): View
    {
        $deliveries = TubDelivery::with(['order', 'items.orderItem', 'user'])
            ->orderByDesc('delivered_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('deliveries.index', compact('deliveries'));
    }

    private function computeRemainingByFlavor($orders, bool $includeSettled = false)
    {
        $grouped = [];
        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $rem = $item->quantity_remaining;
                $key = mb_strtolower(trim($item->flavor)) . '|' . $item->kg_per_tub;
                if (!isset($grouped[$key])) {
                    $grouped[$key] = [
                        'flavor' => $item->flavor,
                        'kg_per_tub' => $item->kg_per_tub,
                        'ordered' => 0,
                        'delivered' => 0,
                        'remaining' => 0,
                        'orders' => [],
                    ];
                }
                $grouped[$key]['ordered'] += $item->quantity_ordered;
                $grouped[$key]['delivered'] += $item->quantity_delivered;
                $grouped[$key]['remaining'] += $rem;
                if ($rem > 0) {
                    $grouped[$key]['orders'][] = [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'remaining' => $rem,
                    ];
                }
            }
        }

        return collect($grouped)
            ->when(!$includeSettled, fn ($c) => $c->filter(fn (array $row) => $row['remaining'] > 0))
            ->sortByDesc('remaining')
            ->values();
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_name' => ['nullable', 'string', 'max:120'],
            'ordered_at' => ['required', 'date'],
            'is_paid' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', 'in:especes,carte_bancaire,mixx,flooz'],
            'amount_fcfa' => ['nullable', 'numeric', 'min:0'],
            'ticket_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.flavor' => ['required', 'string', 'max:120'],
            'items.*.quantity_ordered' => ['required', 'integer', 'min:1'],
            'items.*.kg_per_tub' => ['required', 'numeric', 'min:0.5', 'max:50'],
        ]);

        $order = DB::transaction(function () use ($validated, $request) {
            $nextNumber = ((int) TubOrder::lockForUpdate()->max('order_number')) + 1;
            $isPaid = $request->boolean('is_paid');

            $order = TubOrder::create([
                'order_number' => $nextNumber,
                'client_name' => ($validated['client_name'] ?? null) ?: 'Choco-Latte',
                'ordered_at' => $validated['ordered_at'],
                'is_paid' => $isPaid,
                'payment_method' => $isPaid ? (($validated['payment_method'] ?? null) ?: null) : null,
                'amount_fcfa' => $validated['amount_fcfa'] ?? null,
                'ticket_number' => ($validated['ticket_number'] ?? null) ?: null,
                'notes' => ($validated['notes'] ?? null) ?: null,
                'user_id' => $request->user()?->id,
            ]);

            foreach ($validated['items'] as $line) {
                TubOrderItem::create([
                    'tub_order_id' => $order->id,
                    'flavor' => trim($line['flavor']),
                    'quantity_ordered' => (int) $line['quantity_ordered'],
                    'kg_per_tub' => (float) $line['kg_per_tub'],
                ]);
            }

            return $order;
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Commande {$order->order_number} enregistrée.");
    }

    public function show(TubOrder $order): View
    {
        $order->load(['items.deliveryItems', 'deliveries.items.orderItem', 'deliveries.user', 'user']);

        return view('orders.show', compact('order'));
    }

    public function deliver(Request $request, TubOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'delivered_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($validated, $order, $request) {
            $order->load(['items.deliveryItems']);
            $linesToDeliver = [];
            $totalToDeliver = 0;

            foreach ($order->items as $item) {
                $qty = (int) ($validated['quantities'][$item->id] ?? 0);
                if ($qty <= 0) {
                    continue;
                }

                $remaining = $item->quantity_remaining;
                if ($qty > $remaining) {
                    throw ValidationException::withMessages([
                        'quantities' => "Livraison refusée pour {$item->flavor} : quantité ({$qty}) supérieure au reste ({$remaining} bac(s)).",
                    ]);
                }

                $linesToDeliver[] = ['item' => $item, 'qty' => $qty];
                $totalToDeliver += $qty;
            }

            if ($totalToDeliver === 0) {
                throw ValidationException::withMessages([
                    'quantities' => 'Veuillez saisir au moins 1 bac à livrer.',
                ]);
            }

            $delivery = TubDelivery::create([
                'tub_order_id' => $order->id,
                'delivered_at' => $validated['delivered_at'],
                'notes' => ($validated['notes'] ?? null) ?: null,
                'user_id' => $request->user()?->id,
            ]);

            foreach ($linesToDeliver as $line) {
                TubDeliveryItem::create([
                    'tub_delivery_id' => $delivery->id,
                    'tub_order_item_id' => $line['item']->id,
                    'quantity_delivered' => $line['qty'],
                ]);
            }
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Livraison enregistrée sur la commande {$order->order_number}.");
    }

    public function destroyDelivery(TubDelivery $delivery): RedirectResponse
    {
        $orderId = $delivery->tub_order_id;
        $delivery->delete();

        return redirect()
            ->route('orders.show', $orderId)
            ->with('success', 'Livraison annulée et reste recalculé.');
    }

    public function updatePayment(Request $request, TubOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'is_paid' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', 'in:especes,carte_bancaire,mixx,flooz'],
            'amount_fcfa' => ['nullable', 'numeric', 'min:0'],
            'ticket_number' => ['nullable', 'string', 'max:100'],
        ]);

        $isPaid = $request->boolean('is_paid');

        $order->update([
            'is_paid' => $isPaid,
            'payment_method' => $isPaid ? (($validated['payment_method'] ?? null) ?: null) : null,
            'amount_fcfa' => $validated['amount_fcfa'] ?? null,
            'ticket_number' => ($validated['ticket_number'] ?? null) ?: null,
        ]);

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Informations de paiement mises à jour pour la commande {$order->order_number}.");
    }

    public function exportPdf(Request $request): Response
    {
        $orders = TubOrder::with(['items.deliveryItems', 'deliveries.items.orderItem'])
            ->orderBy('order_number')
            ->get();

        $totalOrdered = $orders->sum(fn (TubOrder $o) => $o->total_ordered);
        $totalDelivered = $orders->sum(fn (TubOrder $o) => $o->total_delivered);
        $totalRemaining = max(0, $totalOrdered - $totalDelivered);
        $totalEmptyReturned = (int) EmptyTubReturn::sum('quantity_returned');
        $emptyTubsAtClient = max(0, $totalDelivered - $totalEmptyReturned);
        $remainingByFlavor = $this->computeRemainingByFlavor($orders);
        $emptyReturns = EmptyTubReturn::orderByDesc('returned_at')->get();
        $userName = $request->user()?->name ?? 'Glace Royale';

        $pdf = Pdf::loadView('reports.bacs-pdf', compact(
            'orders',
            'totalOrdered',
            'totalDelivered',
            'totalRemaining',
            'totalEmptyReturned',
            'emptyTubsAtClient',
            'remainingByFlavor',
            'emptyReturns',
            'userName'
        ))->setPaper('a4', 'portrait');

        return $pdf->download('Rapport_Gestion_Commandes_' . date('Y-m-d') . '.pdf');
    }

    public function exportOrderPdf(Request $request, TubOrder $order): Response
    {
        $order->load(['items.deliveryItems', 'deliveries.items.orderItem']);
        $userName = $request->user()?->name ?? 'Glace Royale';

        $pdf = Pdf::loadView('reports.order-pdf', compact('order', 'userName'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("Commande_{$order->order_number}_ChocoLatte_" . date('Y-m-d') . '.pdf');
    }

    public function exportJson(): Response
    {
        $payload = [
            'exported_at' => now()->toIso8601String(),
            'orders' => TubOrder::with(['items', 'deliveries.items'])->orderBy('order_number')->get(),
            'empty_tub_returns' => EmptyTubReturn::orderByDesc('returned_at')->get(),
        ];

        return response(
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            200,
            [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="suivi_bacs_' . date('Y-m-d') . '.json"',
            ]
        );
    }
}
