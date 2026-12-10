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
}
