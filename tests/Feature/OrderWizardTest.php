<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureLicensed;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderWizardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $this->withoutMiddleware(EnsureLicensed::class);
        $this->actingAs(\App\Models\User::factory()->create(['master_slot' => 1]));
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        parent::tearDown();
    }

    public function test_customer_launches_three_step_modal_in_each_language(): void
    {
        $customer = Customer::create(['name' => 'Wizard customer']);
        foreach (['en', 'ur', 'sd'] as $locale) {
            $this->withSession(['locale' => $locale])->get('/customers/'.$customer->id)
                ->assertOk()->assertSee('data-order-create', false)->assertDontSee('/new-order');
            $response = $this->get('/customers/'.$customer->id.'/order');
            $response->assertOk()->assertSee('data-customer-id="'.$customer->id.'"', false)
                ->assertSee('data-step="1"', false)->assertSee('data-step="2"', false)
                ->assertSee('data-step="3"', false)->assertDontSee('data-step="4"', false)
                ->assertDontSee('order-customer-search')->assertDontSee('<html', false);
        }
        $this->get('/new-order')->assertNotFound();
        $this->get('/customers/99999/order')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('/new-order');
    }

    public function test_measurements_are_required_and_order_saves_for_selected_customer(): void
    {
        $customer = Customer::create(['name' => 'Order customer']);
        $data = [
            'customer_id' => $customer->id,
            'items' => [['garment' => 'waistcoat', 'quantity' => 2, 'price' => 1200]],
            'delivery_date' => today()->addDays(3)->toDateString(),
            'advance' => 500,
            'note' => 'Modal order',
        ];
        $this->postJson('/orders', $data)->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->get('/orders/measurements?customer='.$customer->id.'&items[]=waistcoat')
            ->assertOk()->assertSee('data-missing="1"', false);
        $customer->measurements()->create([
            'part' => 'waistcoat',
            'sizes' => ['length' => 30, 'chest' => 40, 'waist' => 34, 'shoulder' => 18],
            'options' => ['fitting' => 'regular'],
        ]);
        $this->get('/orders/measurements?customer='.$customer->id.'&items[]=waistcoat')
            ->assertOk()->assertSee('data-missing="0"', false);
        $this->postJson('/orders', array_replace($data, ['advance' => 2500]))
            ->assertUnprocessable()->assertJsonValidationErrors('advance');
        $response = $this->postJson('/orders', $data)->assertOk();
        $order = Order::sole();
        $this->assertSame($customer->id, $order->customer_id);
        $this->assertSame(2400, $order->total);
        $this->assertSame(1900, $order->balance);
        $this->assertSame(2, $order->items->sole()->quantity);
        $this->get($response->json('receipt_url'))->assertOk()->assertSee('Order customer');
        $this->get('/customers/'.$customer->id)->assertOk()->assertSee($order->receipt_number);
        $this->get('/orders/'.$order->id.'/edit')->assertOk()
            ->assertSee('data-editing="1"', false)->assertDontSee('data-step="4"', false);
    }
}
