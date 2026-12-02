<?php

namespace Tests\Feature;

use App\Models\EmptyTubReturn;
use App\Models\TubDelivery;
use App\Models\TubOrder;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TubTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_loads_four_orders_with_14_tubs_remaining(): void
    {
        $this->seed(DatabaseSeeder::class);

        $orders = TubOrder::with('items.deliveryItems')->get();
        $this->assertCount(4, $orders);

        $ordered = $orders->sum(fn (TubOrder $o) => $o->total_ordered);
        $delivered = $orders->sum(fn (TubOrder $o) => $o->total_delivered);

        $this->assertEquals(43, $ordered);
        $this->assertEquals(29, $delivered);
        $this->assertEquals(14, $ordered - $delivered);
    }

    public function test_full_tub_tracking_workflow_and_overdelivery_rejection(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)
            ->post(route('orders.store'), [
                'client_name' => 'Choco-Latte',
                'ordered_at' => '2026-12-01',
                'is_paid' => '1',
                'amount_fcfa' => 90000,
                'ticket_number' => '125200',
                'items' => [
                    ['flavor' => 'Pistache', 'quantity_ordered' => 5, 'kg_per_tub' => 3],
                ],
            ])
            ->assertRedirect();

        $order = TubOrder::firstOrFail();
        $this->assertEquals(1, $order->order_number);
        $item = $order->items()->firstOrFail();

        // Livraison supérieure au reste -> refusée
        $this->actingAs($user)
            ->post(route('orders.deliver', $order), [
                'delivered_at' => '2026-12-01',
                'quantities' => [$item->id => 6],
            ])
            ->assertSessionHasErrors('quantities');

        // Livraison partielle valide de 3 bacs
        $this->actingAs($user)
            ->post(route('orders.deliver', $order), [
                'delivered_at' => '2026-12-01',
                'quantities' => [$item->id => 3],
            ])
            ->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertEquals(3, $order->total_delivered);
        $this->assertEquals(2, $order->total_remaining);

        // Annulation de la livraison
        $delivery = TubDelivery::firstOrFail();
        $this->actingAs($user)
            ->delete(route('deliveries.destroy', $delivery))
            ->assertRedirect(route('orders.show', $order));

        $this->assertEquals(5, $order->fresh()->total_remaining);

        // Retour de bacs vides
        $this->actingAs($user)
            ->post(route('returns.store'), [
                'returned_at' => '2026-12-01',
                'quantity_returned' => 4,
            ])
            ->assertRedirect(route('returns.index'));

        $this->assertEquals(4, EmptyTubReturn::sum('quantity_returned'));

        // Pages structurées
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Avancement global des livraisons');
        $this->actingAs($user)->get(route('orders.index'))->assertOk()->assertSee('Liste des commandes');
        $this->actingAs($user)->get(route('orders.flavors'))->assertOk()->assertSee('Pistache');
        $this->actingAs($user)->get(route('deliveries.index'))->assertOk()->assertSee('Historique des livraisons');

        // Exports PDF et JSON
        $this->actingAs($user)
            ->get(route('export.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)
            ->get(route('orders.pdf', $order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)
            ->get(route('export.json'))
            ->assertOk()
            ->assertHeader('content-type', 'application/json; charset=UTF-8');
    }
}
