<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport de Gestion des Commandes — Choco-Latte</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 16px; margin: 0 0 3px 0; color: #0f172a; }
        h2 { font-size: 12px; margin: 14px 0 6px 0; color: #0f172a; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        .meta { font-size: 9px; color: #64748b; margin-bottom: 12px; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .summary td { border: 1px solid #cbd5e1; padding: 6px 8px; background: #f8fafc; font-size: 9.5px; }
        table.orders { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.orders th, table.orders td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; vertical-align: top; }
        table.orders th { background: #0f172a; color: #ffffff; font-size: 9px; text-transform: uppercase; }
        table.orders tfoot th { background: #f1f5f9; color: #0f172a; }
        .center { text-align: center !important; }
        .signatures { width: 100%; border-collapse: collapse; margin-top: 22px; page-break-inside: avoid; }
        .signatures td { width: 50%; padding: 10px 14px; bforder: 1px dashed #94a3b8; height: 80px; vertical-align: top; }
    </style>
</head>
<body>
    <h1>Rapport de Gestion des Commandes — Choco-Latte</h1>
    <div class="meta">Édité le {{ now()->format('d/m/Y à H:i') }} par {{ $userName }}</div>

    <table class="summary">
        <tr>
            <td><strong>Commandés :</strong> {{ $totalOrdered }} bacs</td>
            <td><strong>Livrés :</strong> {{ $totalDelivered }} bacs</td>
            <td><strong>Reste à livrer :</strong> {{ $totalRemaining }} bacs</td>
            <td><strong>Bacs vides rendus :</strong> {{ $totalEmptyReturned }}</td>
            <td><strong>Vides chez client :</strong> {{ $emptyTubsAtClient }}</td>
        </tr>
    </table>

    <h2>1. Détail des commandes</h2>
    <table class="orders">
        <thead>
            <tr>
                <th>Cmd</th>
                <th>Date</th>
                <th>Saveurs (livré / commandé)</th>
                <th>Livraisons effectuées</th>
                <th class="center">Cmd</th>
                <th class="center">Livré</th>
                <th class="center">Reste</th>
                <th>Paiement</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orders as $order)
                <tr>
                    <td><strong>{{ $order->order_number }}</strong></td>
                    <td>{{ $order->ordered_at->format('d/m/Y') }}</td>
                    <td>
                        @foreach ($order->items as $item)
                            <div>
                                {{ $item->flavor }} ({{ rtrim(rtrim(number_format($item->kg_per_tub, 2, ',', ' '), '0'), ',') }} kg) :
                                {{ $item->quantity_delivered }}/{{ $item->quantity_ordered }}
                                @if ($item->quantity_remaining > 0)
                                    — <strong>Reste {{ $item->quantity_remaining }}</strong>
                                @endif
                            </div>
                        @endforeach
                    </td>
                    <td>
                        @forelse ($order->deliveries as $del)
                            <div>
                                {{ $del->delivered_at->format('d/m/Y') }} : {{ $del->total_quantity }} bac(s)
                            </div>
                        @empty
                            <span style="color: #64748b;">Aucune</span>
                        @endforelse
                    </td>
                    <td class="center">{{ $order->total_ordered }}</td>
                    <td class="center">{{ $order->total_delivered }}</td>
                    <td class="center"><strong>{{ $order->total_remaining }}</strong></td>
                    <td>
                        {{ $order->is_paid ? 'Payée' : 'Non payée' }}
                        @if ($order->is_paid && $order->payment_method_label) ({{ $order->payment_method_label }}) @endif
                        @if ($order->amount_fcfa) <br>{{ number_format($order->amount_fcfa, 0, ',', ' ') }} F @endif
                        @if ($order->ticket_number) <br>Ticket {{ $order->ticket_number }} @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4">TOTAL GÉNÉRAL</th>
                <th class="center">{{ $totalOrdered }}</th>
                <th class="center">{{ $totalDelivered }}</th>
                <th class="center">{{ $totalRemaining }}</th>
                <th></th>
            </tr>
        </tfoot>
    </table>

    @if ($remainingByFlavor->isNotEmpty())
        <h2>2. Reste à livrer par saveur (toutes commandes confondues)</h2>
        <table class="orders">
            <thead>
                <tr>
                    <th>Saveur</th>
                    <th class="center">Poids / bac</th>
                    <th class="center">Commandés</th>
                    <th class="center">Livrés</th>
                    <th class="center">Reste</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($remainingByFlavor as $row)
                    <tr>
                        <td><strong>{{ $row['flavor'] }}</strong></td>
                        <td class="center">{{ rtrim(rtrim(number_format($row['kg_per_tub'], 2, ',', ' '), '0'), ',') }} kg</td>
                        <td class="center">{{ $row['ordered'] }}</td>
                        <td class="center">{{ $row['delivered'] }}</td>
                        <td class="center"><strong>{{ $row['remaining'] }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($emptyReturns->isNotEmpty())
        <h2>3. Historique des bacs vides rendus</h2>
        <table class="orders">
            <thead>
                <tr>
                    <th>Date</th>
                    <th class="center">Quantité rendue</th>
                    <th>Observation</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($emptyReturns as $ret)
                    <tr>
                        <td>{{ $ret->returned_at->format('d/m/Y') }}</td>
                        <td class="center">{{ $ret->quantity_returned }}</td>
                        <td>{{ $ret->notes ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="signatures">
        <tr>
            <td>
                <strong>Signature Glace Royale (Fournisseur)</strong><br>
                <span style="font-size: 8.5px; color: #64748b;">Date & Visa :</span>
            </td>
            <td>
                <strong>Signature Choco-Latte (Client)</strong><br>
                <span style="font-size: 8.5px; color: #64748b;">Date & Visa :</span>
            </td>
        </tr>
    </table>
</body>
</html>
