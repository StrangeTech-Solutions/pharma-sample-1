<?php

namespace Tests\Feature;

use App\Services\Setup;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MySqlInstallTest extends TestCase
{
    public function test_fresh_install()
    {
        if (! getenv('TEST_MYSQL_SOCKET')) {
            $this->markTestSkipped('Requires a disposable empty MySQL database');
        }
        $dir = sys_get_temp_dir().'/pharma-'.bin2hex(random_bytes(8));
        mkdir($dir, 0700);
        config(['setup_root' => $dir, 'database.connections.mysql.unix_socket' => getenv('TEST_MYSQL_SOCKET'), 'app.debug' => false]);
        $db = ['database' => getenv('TEST_MYSQL_DATABASE'), 'host' => 'localhost', 'port' => 3306, 'username' => getenv('TEST_MYSQL_USER'), 'password' => getenv('TEST_MYSQL_PASSWORD')];
        $this->assertSame('empty', Setup::databaseState($db), 'Use an empty disposable database.');
        DB::statement('CREATE TABLE migrations (marker INT)');
        DB::statement('INSERT INTO migrations VALUES (42)');
        $this->assertSame('partial', Setup::databaseState($db));
        $this->approveInstaller();
        $this->withSession(['step' => 7, 'setup' => ['db' => $db]])->post('/install', ['step' => 7])->assertStatus(409)->assertSee('no longer empty');
        $this->assertEquals(42, DB::table('migrations')->value('marker'));
        DB::statement('DROP TABLE migrations');
        // Fail at the migration boundary on an empty disposable database.
        $kernel = Artisan::getFacadeRoot();
        try {
            Artisan::shouldReceive('call')->once()->with('migrate', ['--force' => true, '--seed' => true])->andReturn(1);
            $this->post('/install', ['step' => 7])->assertSessionHasErrors();
            $this->assertFileExists(Setup::path('installing'));
            $this->assertFileDoesNotExist(Setup::path());
            $this->assertFileDoesNotExist(Setup::path('pending'));
            $this->get('/install')->assertStatus(409)->assertSee('schema and seed data');
            $this->post('/install', ['step' => 7])->assertStatus(409);
        } finally {
            Artisan::swap($kernel);
        }
        // Simulate a clean recovery deployment, preserving the interrupted one.
        $clean = $dir.'/fresh';
        mkdir($clean, 0700);
        config(['setup_root' => $clean]);
        $this->flushSession();
        $approval = $this->approveInstaller();
        $steps = [1 => [], 2 => [], 3 => $db, 4 => ['name' => 'Store', 'owner' => 'Owner', 'address' => 'Road', 'state' => 'A', 'district' => 'B', 'pin' => '123456', 'phone' => '12345678', 'email' => 'store@example.org', 'number' => '123', 'type' => 'A', 'expires' => '2031-01-01'], 5 => ['name' => 'Owner', 'email' => 'me@example.org', 'password' => 'Passphrase!123', 'password_confirmation' => 'Passphrase!123'], 6 => ['theme' => 'classic'], 7 => []];
        foreach ($steps as $step => $data) {
            $this->get('/install')->assertOk();
            if ($step === 3) {
                $this->post('/install', ['step' => 3, 'username' => 'invalid'] + $db)->assertSessionHasErrors()->assertSessionMissing('_old_input');
                $this->get('/install')->assertDontSee($db['password'])->assertDontSee($db['database'])->assertDontSee($db['username']);
            }
            $this->post('/install', compact('step') + $data)->assertSessionHasNoErrors()->assertRedirect($step === 7 ? '/login' : '/install');
        }
        $this->assertFileDoesNotExist($approval);
        $this->assertFileDoesNotExist(Setup::path('pending'));
        $this->assertSame(0600, fileperms(Setup::path()) & 0777);
        $this->get('/install')->assertNotFound();
        $this->post('/install', ['step' => 7])->assertNotFound();
        $this->assertSame('existing', Setup::databaseState($db));
        $this->assertFileDoesNotExist(Setup::path('installing'));
        $this->assertSame($db['database'], decrypt(file_get_contents(Setup::path()))['database']);
        $this->assertTrue(Hash::check($steps[5]['password'], DB::table('users')->value('password')));
        $this->assertEquals(3, DB::table('information_schema.columns')->whereRaw('table_schema=database()')->whereIn('table_name', ['medicines', 'batches'])->whereIn('column_name', ['cost', 'mrp'])->where('numeric_precision', 8)->where('numeric_scale', 2)->count());
        config(['installed' => true]);
        $this->get('/')->assertSee('Store')->assertViewIs('themes.classic.site');
        $this->get('/pharmacy')->assertRedirect('/');
        $this->post('/login', $steps[5])->assertRedirect('/admin');
    }
}
