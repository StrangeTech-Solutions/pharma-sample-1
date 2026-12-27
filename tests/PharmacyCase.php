<?php

namespace Tests;

use App\Models\Entry as E;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

abstract class PharmacyCase extends TestCase
{
    use DatabaseMigrations;

    protected $admin;

    private static ?string $suiteDatabase = null;

    protected function beforeRefreshingDatabase()
    {
        $connection = DB::connection();
        if ($connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() === ':memory:') {
            return;
        }
        if ($connection->getDriverName() !== 'mysql' || ! str_starts_with($connection->getDatabaseName(), 'pharmacy_test_')
            || ! $connection->getConfig('unix_socket') || $connection->getConfig('unix_socket') !== getenv('TEST_MYSQL_SOCKET')
            || (self::$suiteDatabase !== $connection->getDatabaseName() && $connection->select('SHOW TABLES') !== [])) {
            throw new \RuntimeException('Tests require an empty, isolated pharmacy_test_ database.');
        }
        self::$suiteDatabase = $connection->getDatabaseName();
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['installed' => true, 'setup_root' => Storage::disk('local')->path('')]);
        $this->seed();
        $this->admin = User::factory()->create();
        E::rows('system')->create(['timezone' => 'Asia/Kolkata', 'threshold' => 3, 'public_url' => 'https://example.org']);
        E::rows('website')->create(['name' => 'Example', 'availability' => 1]);
        E::rows('profile')->create(['name' => 'Example', 'owner' => 'Hidden Owner', 'address' => 'Street', 'state' => 'State', 'district' => 'District', 'phone' => '12345678', 'email' => 'office@example.org', 'pin' => '123456']);
    }
}
