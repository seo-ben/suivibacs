<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Commande {{ $order->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h1 { font-size: 17px; margin: 0 0 4px 0; color: #0f172a; }
        .meta { font-size: 10px; color: #64748b; margin-bottom: 14px; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.items th, table.items td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        table.items th { background: #0f172a; color: #ffffff; font-size: 10px; text-transform: uppercase; }
        .center { text-align: center !important; }
        .signatures { width: 100%; border-collapse: collapse; margin-top: 30px; }
        .signatures td { width: 50%; padding: 10px 14px; border: 1px dashed #94a3b8; height: 90px; vertical-align: top; }
    </style>
</head>
<body>
    <h1>Bon de Suivi — Commande {{ $order->order_number }} ({{ $order->client_name }})</h1>
    <div class="meta">
        Date commande : {{ $order->ordered_at->format('d/m/Y') }}
        • Paiement : {{ $order->is_paid ? 'Payée' : 'Non payée' }}
        @if ($order->is_paid && $order->payment_method_label) ({{ $order->payment_method_label }}) @endif
        @if ($order->amount_fcfa) — {{ number_format($order->amount_fcfa, 0, ',', ' ') }} FCFA @endif
        @if ($order->ticket_number) • Ticket : {{ $order->ticket_number }} @endif
        <br>Édité le {{ now()->format('d/m/Y à H:i') }} par {{ $userName }}
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>Saveur</th>
                <th class="center">Poids / bac</th>
                <th class="center">Commandé</th>
                <th class="center">Livré</th>
                <th class="center">Reste</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->flavor }}</td>
                    <td class="center">{{ rtrim(rtrim(number_format($item->kg_per_tub, 2, ',', ' '), '0'), ',') }} kg</td>
                    <td class="center">{{ $item->quantity_ordered }}</td>
                    <td class="center">{{ $item->quantity_delivered }}</td>
                    <td class="center"><strong>{{ $item->quantity_remaining }}</strong></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="2">TOTAL</th>
                <th class="center">{{ $order->total_ordered }}</th>
                <th class="center">{{ $order->total_delivered }}</th>
                <th class="center">{{ $order->total_remaining }}</th>
            </tr>
        </tfoot>
    </table>

    @if ($order->deliveries->isNotEmpty())
        <h2 style="font-size: 13px; margin-bottom: 6px;">Historique des livraisons</h2>
        <table class="items">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Détail livré</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->deliveries as $delivery)
                    <tr>
                        <td>{{ $delivery->delivered_at->format('d/m/Y') }}</td>
                        <td>
                            @foreach ($delivery->items as $dItem)
                                {{ $dItem->orderItem?->flavor }}: {{ $dItem->quantity_delivered }} bac(s){{ !$loop->last ? ', ' : '' }}
                            @endforeach
                        </td>
                        <td>{{ $delivery->notes ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="signatures">
        <tr>
            <td>
                <strong>Signature Glace Royale (Fournisseur)</strong><br>
                <span style="font-size: 9px; color: #64748b;">Date & Visa :</span>
            </td>
            <td>
                <strong>Signature Choco-Latte (Client)</strong><br>
                <span style="font-size: 9px; color: #64748b;">Date & Visa :</span>
            </td>
        </tr>
    </table>
</body>
</html>
