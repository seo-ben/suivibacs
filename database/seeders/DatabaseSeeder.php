<?php

namespace Database\Seeders;

use App\Models\TubDelivery;
use App\Models\TubDeliveryItem;
use App\Models\TubOrder;
use App\Models\TubOrderItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::whereIn('email', ['admin@suivibacs.local', 'chocolatte@suivibacs.local'])->delete();

        $admin = User::updateOrCreate(
            ['email' => 'bacsadmin@glaceroyale.com'],
            [
                'name' => 'Glace Royale Admin',
                'role' => 'admin',
                'password' => Hash::make('Bacs@2026!Glace'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'chocolatte@glaceroyale.com'],
            [
                'name' => 'Choco-Latte',
                'role' => 'client',
                'password' => Hash::make('Choco@2026!Bacs'),
            ]
        );

        if (TubOrder::count() > 0) {
            return;
        }

        // Commande 1 : 28/11/2026, ticket 124957, 156 000 FCFA, payée, 10 bacs tout livré
        $o1 = TubOrder::create([
            'order_number' => 1,
            'client_name' => 'Choco-Latte',
            'ordered_at' => '2026-11-28',
            'is_paid' => true,
            'amount_fcfa' => 156000,
            'ticket_number' => '124957',
            'user_id' => $admin->id,
        ]);
        $o1Items = [
            TubOrderItem::create(['tub_order_id' => $o1->id, 'flavor' => 'Vanille', 'quantity_ordered' => 4, 'kg_per_tub' => 3]),
            TubOrderItem::create(['tub_order_id' => $o1->id, 'flavor' => 'Chocolat', 'quantity_ordered' => 3, 'kg_per_tub' => 3]),
            TubOrderItem::create(['tub_order_id' => $o1->id, 'flavor' => 'Fraise', 'quantity_ordered' => 3, 'kg_per_tub' => 3]),
        ];
        $d1 = TubDelivery::create(['tub_order_id' => $o1->id, 'delivered_at' => '2026-11-28', 'user_id' => $admin->id, 'notes' => 'Livraison complète']);
        foreach ($o1Items as $it) {
            TubDeliveryItem::create(['tub_delivery_id' => $d1->id, 'tub_order_item_id' => $it->id, 'quantity_delivered' => $it->quantity_ordered]);
        }

        // Commande 2 : 29/11/2026, ticket 125059, 222 000 FCFA, payée, 14 bacs (tout livré sauf 2 bacs de Lotus)
        $o2 = TubOrder::create([
            'order_number' => 2,
            'client_name' => 'Choco-Latte',
            'ordered_at' => '2026-11-29',
            'is_paid' => true,
            'amount_fcfa' => 222000,
            'ticket_number' => '125059',
            'user_id' => $admin->id,
        ]);
        $o2Vanille = TubOrderItem::create(['tub_order_id' => $o2->id, 'flavor' => 'Vanille', 'quantity_ordered' => 6, 'kg_per_tub' => 3]);
        $o2Choc    = TubOrderItem::create(['tub_order_id' => $o2->id, 'flavor' => 'Chocolat', 'quantity_ordered' => 4, 'kg_per_tub' => 3]);
        $o2Lotus   = TubOrderItem::create(['tub_order_id' => $o2->id, 'flavor' => 'Lotus', 'quantity_ordered' => 4, 'kg_per_tub' => 3]);
        $d2 = TubDelivery::create(['tub_order_id' => $o2->id, 'delivered_at' => '2026-11-29', 'user_id' => $admin->id, 'notes' => 'Reste 2 Lotus']);
        TubDeliveryItem::create(['tub_delivery_id' => $d2->id, 'tub_order_item_id' => $o2Vanille->id, 'quantity_delivered' => 6]);
        TubDeliveryItem::create(['tub_delivery_id' => $d2->id, 'tub_order_item_id' => $o2Choc->id, 'quantity_delivered' => 4]);
        TubDeliveryItem::create(['tub_delivery_id' => $d2->id, 'tub_order_item_id' => $o2Lotus->id, 'quantity_delivered' => 2]);

        // Commande 3 : 30/11/2026, 12 bacs (4 de 3kg, 8 de 2kg) - Vanille livrée; reste 2 Chocolat et 3 Oréo
        $o3 = TubOrder::create([
            'order_number' => 3,
            'client_name' => 'Choco-Latte',
            'ordered_at' => '2026-11-30',
            'is_paid' => false,
            'notes' => '4 bacs de 3kg et 8 bacs de 2kg',
            'user_id' => $admin->id,
        ]);
        $o3Vanille = TubOrderItem::create(['tub_order_id' => $o3->id, 'flavor' => 'Vanille', 'quantity_ordered' => 4, 'kg_per_tub' => 3]);
        $o3Choc    = TubOrderItem::create(['tub_order_id' => $o3->id, 'flavor' => 'Chocolat', 'quantity_ordered' => 4, 'kg_per_tub' => 2]);
        $o3Oreo    = TubOrderItem::create(['tub_order_id' => $o3->id, 'flavor' => 'Oréo', 'quantity_ordered' => 4, 'kg_per_tub' => 2]);
        $d3 = TubDelivery::create(['tub_order_id' => $o3->id, 'delivered_at' => '2026-11-30', 'user_id' => $admin->id, 'notes' => 'Vanille + partiel Chocolat/Oréo']);
        TubDeliveryItem::create(['tub_delivery_id' => $d3->id, 'tub_order_item_id' => $o3Vanille->id, 'quantity_delivered' => 4]);
        TubDeliveryItem::create(['tub_delivery_id' => $d3->id, 'tub_order_item_id' => $o3Choc->id, 'quantity_delivered' => 2]);
        TubDeliveryItem::create(['tub_delivery_id' => $d3->id, 'tub_order_item_id' => $o3Oreo->id, 'quantity_delivered' => 1]);

        // Commande 4 : 01/12/2026, 7 bacs de 3 kg - rien de livré pour l'instant
        $o4 = TubOrder::create([
            'order_number' => 4,
            'client_name' => 'Choco-Latte',
            'ordered_at' => '2026-12-01',
            'is_paid' => false,
            'user_id' => $admin->id,
        ]);
        TubOrderItem::create(['tub_order_id' => $o4->id, 'flavor' => 'Vanille', 'quantity_ordered' => 3, 'kg_per_tub' => 3]);
        TubOrderItem::create(['tub_order_id' => $o4->id, 'flavor' => 'Chocolat', 'quantity_ordered' => 2, 'kg_per_tub' => 3]);
        TubOrderItem::create(['tub_order_id' => $o4->id, 'flavor' => 'Fraise', 'quantity_ordered' => 2, 'kg_per_tub' => 3]);
    }
}
