<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureLicensed;
use App\Models\User;
use App\Models\Customer;
use App\Models\Karigar;
use App\Models\Order;
use App\Support\OrderAssignments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterAndKarigarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $this->withoutMiddleware(EnsureLicensed::class);
    }
    protected function tearDown(): void { DB::purge('sqlite'); parent::tearDown(); }
    private function master(): User
    {
        $master = User::factory()->create(['master_slot' => 1, 'password' => 'correct-password']);
        $this->actingAs($master);
        return $master;
    }
    private function order(): Order
    {
        $customer = Customer::create(['name' => 'Customer']);
        $customer->measurements()->create(['part' => 'waistcoat', 'sizes' => ['length' => 30], 'options' => []]);
        return $customer->orders()->create(['status' => 'received', 'delivery_date' => today()->addDays(3), 'total' => 4800]);
    }
    public function test_setup_is_once_and_only_master_can_sign_in(): void
    {
        $this->get('/customers')->assertRedirect(route('login'));
        $this->getJson('/karigars')->assertUnauthorized();
        $this->get('/login')->assertOk()->assertSee(__('team.setup'));
        $this->post('/master-setup', ['name' => 'Shop master', 'email' => 'master@example.test', 'password' => 'correct-password', 'password_confirmation' => 'correct-password'])->assertRedirect('/');
        $master = User::sole();
        $this->assertTrue(Hash::check('correct-password', $master->password));
        $this->assertSame(1, $master->master_slot);
        $this->post('/master-setup', [])->assertForbidden();
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $other = User::factory()->create(['password' => 'correct-password']);
        $this->post('/login', ['email' => $other->email, 'password' => 'correct-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $master->email, 'password' => 'correct-password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($master);
        $this->actingAs($other)->get('/karigars')->assertForbidden();
        $this->postJson('/orders', [])->assertForbidden();
    }
    public function test_each_dress_can_have_a_different_worker_and_edits_preserve_assignments(): void
    {
        $this->master();
        $workers = collect([Karigar::first()->id]);
        for ($i = 0; $i < 3; $i++) $workers->push(Karigar::create(['name' => 'Worker '.$i])->id);
        $order = $this->order();
        $data = ['items' => [['garment' => 'waistcoat', 'quantity' => 4, 'price' => 1200, 'assignments' => $workers->all()]], 'delivery_date' => today()->addDays(4)->toDateString()];
        $this->putJson('/orders/'.$order->id, $data)->assertOk();
        $item = $order->items()->sole();
        $this->assertSame($workers->all(), $item->assignments->pluck('karigar_id')->all());
        $ids = $item->assignments->modelKeys();
        unset($data['items'][0]['assignments']);
        $data['items'][0]['price'] = 1400;
        $this->putJson('/orders/'.$order->id, $data)->assertOk();
        $this->assertSame($ids, $item->fresh()->assignments->modelKeys());
        $this->assertSame($workers->all(), $item->fresh()->assignments->pluck('karigar_id')->all());
        $data['items'][0]['quantity'] = 2;
        $this->putJson('/orders/'.$order->id, $data)->assertOk();
        $this->assertSame($workers->take(2)->all(), $item->fresh()->assignments->pluck('karigar_id')->all());
        $data['items'][0]['quantity'] = 3;
        $this->putJson('/orders/'.$order->id, $data)->assertOk();
        $this->assertNull($item->fresh()->assignments->last()->karigar_id);
        $this->get('/orders/'.$order->id.'/assignments')->assertOk()->assertSee('Dress 3');
        foreach (['en', 'ur', 'sd'] as $locale) {
            $this->withSession(['locale' => $locale])->get('/karigars')->assertOk();
            $this->get('/karigars/'.$workers->first())->assertOk()->assertSee('Customer');
        }
    }
    public function test_reassignment_is_scoped_and_inactive_staff_cannot_receive_new_work(): void
    {
        $this->master();
        $order = $this->order();
        DB::transaction(fn () => OrderAssignments::sync($order, [['garment' => 'waistcoat', 'quantity' => 2, 'price' => 1200]]));
        $pieces = $order->items()->sole()->assignments;
        $worker = Karigar::create(['name' => 'Inactive', 'active' => false]);
        $payload = array_fill_keys($pieces->modelKeys(), null);
        $payload[$pieces->first()->id] = $worker->id;
        $this->putJson('/orders/'.$order->id.'/assignments', ['assignments' => $payload])->assertUnprocessable();
        $worker->update(['active' => true]);
        $this->putJson('/orders/'.$order->id.'/assignments', ['assignments' => $payload])->assertOk();
        $worker->update(['active' => false]);
        $this->putJson('/orders/'.$order->id.'/assignments', ['assignments' => $payload])->assertOk();
        $payload[99999] = $worker->id;
        $this->putJson('/orders/'.$order->id.'/assignments', ['assignments' => $payload])->assertUnprocessable();
        unset($payload[99999]);
        $order->update(['status' => 'delivered']);
        $this->putJson('/orders/'.$order->id.'/assignments', ['assignments' => $payload])->assertForbidden();
        $this->get('/karigars/'.$worker->id)->assertOk()->assertSee(__('team.no_work'));
    }
    public function test_staff_records_do_not_create_login_accounts(): void
    {
        $this->master();
        $this->postJson('/karigars', ['name' => 'Tailor', 'phone' => '03001234567', 'specialty' => 'Coats', 'active' => 1])->assertOk();
        $this->assertSame(1, User::count());
        $worker = Karigar::where('name', 'Tailor')->firstOrFail();
        $this->putJson('/karigars/'.$worker->id, ['name' => 'Tailor', 'active' => 0])->assertOk();
        $this->assertFalse($worker->fresh()->active);
        $master = Karigar::where('master_slot', 1)->firstOrFail();
        $this->putJson('/karigars/'.$master->id, ['name' => 'Master', 'active' => 0])->assertOk();
        $this->assertTrue($master->fresh()->active);
    }

    public function test_new_order_assignments_and_invalid_assignment_rollback(): void
    {
        $this->master();
        $existing = $this->order();
        $worker = Karigar::first();
        $data = ['customer_id' => $existing->customer_id, 'items' => [['garment' => 'waistcoat', 'quantity' => 2, 'price' => 1000, 'assignments' => [$worker->id, null]]], 'delivery_date' => today()->addDay()->toDateString()];
        $this->postJson('/orders', $data)->assertOk();
        $created = Order::latest('id')->first();
        $this->assertSame([$worker->id, null], $created->items()->sole()->assignments->pluck('karigar_id')->all());
        $data['items'][0]['assignments'] = [$worker->id];
        $this->postJson('/orders', $data)->assertUnprocessable();
        $this->assertSame(2, Order::count());
        $this->putJson('/orders/'.$created->id, $data)->assertUnprocessable();
        $this->assertSame([$worker->id, null], $created->items()->sole()->assignments->pluck('karigar_id')->all());
    }

    public function test_profile_photo_upload_replace_remove_and_access_control(): void
    {
        $this->master();
        $worker = Karigar::first();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jC1kAAAAASUVORK5CYII=');
        $upload = fn () => \Illuminate\Http\UploadedFile::fake()->createWithContent('photo.png', $png);
        $this->post('/karigars/'.$worker->id, ['_method' => 'PUT', 'name' => 'Master', 'active' => 1, 'photo' => $upload()], ['Accept' => 'application/json'])->assertOk();
        $this->get('/karigars/'.$worker->id.'/photo')->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent($png);
        $this->post('/karigars/'.$worker->id, ['_method' => 'PUT', 'name' => 'Master', 'active' => 1, 'photo' => $upload()], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame(1, $worker->photo()->count());
        $bad = \Illuminate\Http\UploadedFile::fake()->createWithContent('bad.svg', '<svg></svg>');
        $this->post('/karigars/'.$worker->id, ['_method' => 'PUT', 'name' => 'Master', 'active' => 1, 'photo' => $bad], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('photo');
        $this->assertSame(1, $worker->photo()->count());
        $this->putJson('/karigars/'.$worker->id, ['name' => 'Master', 'active' => 1, 'remove_photo' => 1])->assertOk();
        $this->get('/karigars/'.$worker->id.'/photo')->assertNotFound();
        $this->post('/logout');
        $this->getJson('/karigars/'.$worker->id.'/photo')->assertUnauthorized();
    }

    public function test_table_search_filters_pagination_and_modal_details(): void
    {
        $this->master();
        $busy = Karigar::create(['name' => 'Busy tailor', 'phone' => '03001234567', 'specialty' => 'Coat specialist', 'active' => true]);
        Karigar::create(['name' => 'Inactive tailor', 'active' => false]);
        $order = $this->order();
        DB::transaction(fn () => OrderAssignments::sync($order, [['garment' => 'waistcoat', 'quantity' => 1, 'price' => 1200, 'assignments' => [$busy->id]]]));
        foreach (['Busy', '03001234567', 'Coat specialist'] as $term) {
            $this->get('/karigars?list=1&q='.urlencode($term))->assertOk()->assertSee('Busy tailor')->assertDontSee('Inactive tailor')->assertDontSee('<html', false);
        }
        $this->get('/karigars?list=1&status=inactive')->assertOk()->assertSee('Inactive tailor')->assertDontSee('Busy tailor');
        $this->get('/karigars?list=1&status=active&work=assigned')->assertOk()->assertSee('Busy tailor')->assertDontSee('Inactive tailor');
        $this->get('/karigars?list=1&work=available')->assertOk()->assertDontSee('Busy tailor');
        $this->get('/karigars?list=1&q=nonexistent')->assertOk()->assertSee(__('team.no_results'));
        $this->get('/karigars/'.$busy->id)->assertOk()->assertSee('team-detail')->assertSee('data-modal-close', false)->assertDontSee('<html', false)->assertSee('Customer');
        $order->update(['status' => 'delivered']);
        $this->get('/karigars?list=1&work=assigned')->assertOk()->assertDontSee('Busy tailor');
        for ($i = 0; $i < 16; $i++) Karigar::create(['name' => 'Paged '.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        $this->get('/karigars?q=Paged')->assertOk()->assertSee('Paged 14')->assertDontSee('Paged 15')->assertSee('data-team-page', false);
        $this->get('/karigars?q=Paged&page=2&list=1')->assertOk()->assertSee('Paged 15')->assertDontSee('Paged 14');
    }
}
