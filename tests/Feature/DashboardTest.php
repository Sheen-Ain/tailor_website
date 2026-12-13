<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Http\Middleware\EnsureLicensed;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $this->withoutMiddleware(EnsureLicensed::class);
        $this->actingAs(\App\Models\User::factory()->create(['master_slot' => 1]));
        $this->travelTo(\Carbon\Carbon::parse('2026-12-10 00:30:00', 'Asia/Karachi'));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        DB::purge('sqlite');
        parent::tearDown();
    }

    private function order(string $status, string $date, string $name): Order
    {
        $customer = Customer::create(['name' => $name]);
        $order = $customer->orders()->create(['status' => $status, 'delivery_date' => $date, 'total' => 1500, 'advance' => 200, 'paid_later' => 300]);
        $order->items()->create(['garment' => 'suit', 'quantity' => 1, 'price' => 1500]);
        return $order;
    }

    public function test_filters_and_dashboard_actions(): void
    {
        $late = $this->order('received', '2026-12-09', 'Late customer');
        $ready = $this->order('ready', '2026-12-10', 'Today customer');
        $this->order('received', '2026-12-11', 'Future customer');
        $this->order('delivered', '2026-12-09', 'Delivered customer');
        $this->assertSame(1, Order::workFilter('today')->count());
        $this->assertSame(1, Order::workFilter('late')->count());
        $this->assertSame(1000, (int) Order::owed()->sum(DB::raw('total - advance - paid_later')));
        foreach (['en', 'ur', 'sd'] as $locale) {
            $this->withSession(['locale' => $locale])->get('/')->assertOk()->assertSee('Late customer')->assertDontSee('Future customer')->assertSee('data-order-pay', false);
        }
        $this->get('/orders?filter=late&q=Late')->assertOk()->assertSee('Late customer')->assertDontSee('Today customer');
        $this->get('/orders?filter=today&list=1')->assertOk()->assertSee('Today customer')->assertDontSee('Delivered customer');
        $this->postJson('/orders/'.$late->id.'/advance')->assertOk();
        $this->assertSame('cut', $late->fresh()->status);
        $this->postJson('/orders/'.$ready->id.'/deliver', ['received' => 400])->assertOk();
        $this->assertSame(600, $ready->fresh()->balance);
        $this->assertSame(0, Order::workFilter('today')->count());
        $this->assertSame(1600, (int) Order::owed()->sum(DB::raw('total - advance - paid_later')));
    }

    public function test_empty_dashboard_and_list_limits(): void
    {
        $this->get('/')->assertOk()->assertSee(__('dashboard.empty_work'));
        for ($i = 0; $i < 12; $i++) {
            $this->order('ready', '2026-12-10', 'Customer '.$i);
        }
        $this->get('/')->assertOk()->assertSee('Customer 9')->assertDontSee('Customer 10');
        $this->assertSame(12, Order::workFilter('today')->count());
    }

    public function test_report_period_totals_and_daily_drilldown(): void
    {
        $old = $this->order('received', '2026-12-09', 'Old customer');
        $old->forceFill(['created_at' => now()->subDays(40)])->save();
        $current = $this->order('delivered', '2026-12-10', 'Recent customer');
        $current->update(['delivered_at' => now()]);
        $report = \App\Support\DashboardReport::make(7);
        $this->assertSame(1, (int) $report['totals']->orders);
        $this->assertSame(1500, (int) $report['totals']->value);
        $this->assertSame(500, (int) $report['totals']->paid);
        $this->assertSame(1000, (int) $report['totals']->balance);
        $this->assertCount(7, $report['trend']);
        $this->assertSame(1, $report['trend'][6]['count']);
        $this->assertSame(1, $report['delivered']);
        $this->assertSame(1, (int) $report['garments']['suit']->quantity);
        $this->get('/?days=7')->assertOk()->assertSee(__('analytics.trend'));
        $this->get('/orders?tab=all&q=10-12-2026')->assertOk()->assertSee('Recent customer')->assertDontSee('Old customer');
    }
}
