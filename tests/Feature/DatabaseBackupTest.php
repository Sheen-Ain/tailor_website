<?php

namespace Tests\Feature;

use App\Support\DatabaseBackup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = storage_path('framework/testing/backup-'.bin2hex(random_bytes(8)));
        File::makeDirectory($this->directory, 0700, true);
        touch($this->directory.'/test.sqlite');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $this->directory.'/test.sqlite']);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        DB::table('customers')->insert(['id' => 1, 'name' => 'Before']);
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_restore_and_recovery_snapshot(): void
    {
        $service = new DatabaseBackup;
        $saved = $service->snapshot();
        DB::table('customers')->where('id', 1)->update(['name' => 'After']);
        $recovery = $service->restore($saved);
        $this->assertSame('Before', DB::table('customers')->value('name'));
        $service->restore($this->directory.'/backups/'.$recovery);
        $this->assertSame('After', DB::table('customers')->value('name'));
    }

    public function test_failure_rolls_back_original_data(): void
    {
        $service = new DatabaseBackup;
        $saved = $service->snapshot();
        DB::table('customers')->where('id', 1)->update(['name' => 'After']);
        DB::unprepared("CREATE TRIGGER reject_restore BEFORE INSERT ON customers BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        try {
            $service->restore($saved);
            $this->fail('Expected restore to fail.');
        } catch (\PDOException $error) {
            $this->assertSame('After', DB::table('customers')->value('name'));
        }
    }

    public function test_incompatible_backup_is_rejected(): void
    {
        $service = new DatabaseBackup;
        $saved = $service->snapshot();
        $source = new \PDO('sqlite:'.$saved);
        $source->exec('DROP TABLE order_items');
        $source = null;
        try {
            $service->restore($saved);
            $this->fail('Expected incompatible backup to be rejected.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('backup', $error->errors());
            $this->assertSame('Before', DB::table('customers')->value('name'));
        }
    }

    public function test_staff_assignments_restore_without_replacing_master_credentials(): void
    {
        $user = \App\Models\User::factory()->create(['master_slot' => 1]);
        $order = \App\Models\Order::create(['customer_id' => 1, 'status' => 'received', 'total' => 2000, 'delivery_date' => today()]);
        $worker = \App\Models\Karigar::create(['name' => 'Worker']);
        $worker->photo()->create(['mime' => 'image/png', 'content' => base64_encode('photo-backup-fixture')]);
        DB::transaction(fn () => \App\Support\OrderAssignments::sync($order, [['garment' => 'coat', 'quantity' => 2, 'price' => 1000, 'assignments' => [$worker->id, null]]]));
        $service = new DatabaseBackup;
        $saved = $service->snapshot();
        $user->update(['name' => 'Current master']);
        $worker->update(['name' => 'Changed']);
        $worker->photo()->delete();
        DB::table('dress_assignments')->update(['karigar_id' => null]);
        $service->restore($saved);
        $this->assertSame('Current master', $user->fresh()->name);
        $this->assertSame('Worker', $worker->fresh()->name);
        $this->assertSame(base64_encode('photo-backup-fixture'), $worker->photo()->sole()->content);
        $this->assertSame($worker->id, $order->items()->sole()->assignments->first()->karigar_id);

        // Simulate the original app's backup, before staff tables existed.
        $source = new \PDO('sqlite:'.$saved);
        $source->exec('DROP TABLE dress_assignments');
        $source->exec('DROP TABLE karigar_photos');
        $source->exec('DROP TABLE karigars');
        $source = null;
        $service->restore($saved);
        $this->assertSame(2, DB::table('dress_assignments')->count());
        $this->assertSame(0, DB::table('dress_assignments')->whereNotNull('karigar_id')->count());
        $this->assertSame('Worker', $worker->fresh()->name);
    }
}
