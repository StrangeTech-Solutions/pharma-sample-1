<?php

namespace Tests\Feature;

use App\Models\Entry as E;
use App\Models\User;
use App\Services\Inventory;
use App\Services\Setup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\PharmacyCase;

class ReleaseTest extends PharmacyCase
{
    public function test_real_session_cookie_attributes_and_forwarding()
    {
        config(['trustedproxy.proxies' => ['192.0.2.10']]);
        foreach ([
            ['http://localhost', '127.0.0.1', 'https', false],
            ['https://example.org', '192.0.2.12', 'http', true],
            ['http://example.org', '192.0.2.10', 'https', true],
            ['http://example.org', '192.0.2.11', 'https', false],
        ] as [$url,$ip,$proto,$secure]) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => $ip])->withHeaders(['X-Forwarded-Proto' => $proto, 'X-Forwarded-Host' => 'invalid.example'])->get($url.'/login');
            $cookie = $response->getCookie(config('session.cookie'), false);
            $this->assertNotNull($cookie);
            $this->assertSame($secure, $cookie->isSecure(), $ip);
            $this->assertTrue($cookie->isHttpOnly());
            $this->assertSame('lax', $cookie->getSameSite());
            $this->assertSame($ip === '192.0.2.10' || str_starts_with($url, 'https:'), request()->isSecure());
            $this->assertNotSame('invalid.example', request()->getHost());
        }
        config(['session.force_secure' => true]);
        $this->assertTrue($this->get('/login')->getCookie(config('session.cookie'), false)->isSecure());
    }

    public function test_production_forces_secure_even_if_tls_headers_missing()
    {
        $this->app['env'] = 'production';
        try {
            $response = $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.55'])->get('http://pharmacy.example/login');
        } finally {
            $this->app['env'] = 'testing';
        }
        $this->assertTrue($response->getCookie(config('session.cookie'), false)->isSecure());
    }

    public function test_database_errors_do_not_log_the_original_message()
    {
        Log::spy();
        report(new \PDOException('Sensitive account detail'));
        Log::shouldHaveReceived('error')->once()->with('Database operation failed.', ['sqlstate' => 'unknown']);
        Log::shouldHaveReceived('error')->once();
    }

    public function test_login_throttle_and_session_destruction()
    {
        $this->assertTrue(Hash::check('password', $this->admin->password));
        $this->post('/login', ['email' => $this->admin->email, 'password' => 'password'])->assertRedirect('/admin');
        $old = session()->getId();
        $token = session()->token();
        session(['private_note' => 'secret']);
        $this->post('/admin/logout')->assertSessionMissing('private_note');
        $this->assertNotSame($old, session()->getId());
        $this->assertNotSame($token, session()->token());
        $this->get('/admin')->assertRedirect('/login');
        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => $this->admin->email, 'password' => 'wrong'])->assertSessionHasErrors();
        }
        $this->post('/login', ['email' => $this->admin->email, 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_concurrent_installation_is_blocked_before_any_connection()
    {
        config(['installed' => false, 'app.debug' => false]);
        $this->approveInstaller();
        $handle = fopen(Setup::path('mutex'), 'c+');
        $this->assertTrue(flock($handle, LOCK_EX));
        try {
            $this->withSession(['step' => 7, 'setup' => []])->post('/install', ['step' => 7])->assertStatus(409)->assertSee('Another installation');
            $this->assertFileDoesNotExist(Setup::path('installing'));
        } finally {
            fclose($handle);
        }
        file_put_contents(Setup::path('installing'), 'records');
        $this->post('/install', ['step' => 7])->assertStatus(409)->assertSee('pharmacy records');
        $this->assertDatabaseHas('profile', ['name' => 'Example']);
        file_put_contents(Setup::path(), 'locked');
        $this->post('/install', ['step' => 7])->assertNotFound();
        $this->assertSame('locked', file_get_contents(Setup::path()));
    }

    private function medicine()
    {
        $cat = E::rows('categories')->create(['name' => 'Published']);

        return E::rows('medicines')->create(['category_id' => $cat->id, 'prescription' => 'Consult pharmacist', 'visible' => 1, 'active' => 1, 'featured' => 1, 'name' => 'Listed']);
    }

    public function test_amounts_and_csv_rollback()
    {
        $this->actingAs($this->admin);
        $m = $this->medicine();
        $row = ['medicine_id' => $m->id, 'manufacturer' => 'Internal source', 'manufactured' => '2020-01-01', 'expires' => '2099-01-01', 'purchased' => 7, 'number' => 'B1'];
        foreach (['1000000', '999999.999', '1.000', '1e4', '-0.01'] as $amount) {
            $this->post('/admin/batches', $row + ['cost' => $amount, 'mrp' => $amount])->assertSessionHasErrors(['cost', 'mrp']);
            $this->post('/admin/medicines/1', ['mrp' => $amount] + $m->toArray())->assertSessionHasErrors('mrp');
        }
        $this->assertDatabaseCount('batches', 0);
        $this->post('/admin/batches', $row + ['cost' => '13.45', 'mrp' => '999999.99'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('batches', ['cost' => '13.45', 'mrp' => '999999.99']);
        $csv = $this->get('/admin/batches/csv')->streamedContent();
        $this->assertStringContainsString('13.45,999999.99,7', $csv);
        [$header,$line] = explode("\n", trim($csv));
        $good = str_replace('B1', 'B2', $line);
        foreach (['1000000.00', '0.001', '2e2'] as $v) {
            $bad = str_replace(['B1', '13.45'], ['B3', $v], $line);
            $this->post('/admin/batches/csv', ['csv' => UploadedFile::fake()->createWithContent('b.csv', "$header\n$good\n$bad\n")])->assertSessionHasErrors('cost');
            $this->assertDatabaseCount('batches', 1);
            $this->assertDatabaseCount('transactions', 1);
        }
        $this->post('/admin/batches/csv', ['csv' => UploadedFile::fake()->createWithContent('b.csv', "$header\n$good\n")])->assertSessionHasNoErrors();
        $this->assertSame(14, $m->stock());
        $medCsv = $this->get('/admin/medicines/csv')->streamedContent();
        $rows = explode("\n", trim($medCsv));
        $cells = str_getcsv($rows[1], ',', '"', '');
        $cells[array_search('mrp', explode(',', $rows[0]), true)] = '999999.999';
        $this->post('/admin/medicines/csv', ['csv' => UploadedFile::fake()->createWithContent('m.csv', $rows[0]."\n".implode(',', $cells))])->assertSessionHasErrors('mrp');
        $this->assertDatabaseCount('medicines', 1);
    }

    public function test_private_inventory_and_category_visibility()
    {
        $m = $this->medicine();
        $cat = E::rows('categories')->create(['name' => 'PrivateCategory']);
        E::rows('medicines')->create(['name' => 'HiddenDrug', 'category_id' => $cat->id, 'prescription' => 'Consult pharmacist', 'visible' => 0, 'active' => 1, 'featured' => 1]);
        $batch = Inventory::receive(['medicine_id' => $m->id, 'number' => 'PrivateBatch', 'manufacturer' => 'PrivateSource', 'manufactured' => '2020-01-01', 'expires' => '2099-01-01', 'purchased' => 10, 'cost' => '438.27', 'mrp' => '601.99']);
        Inventory::adjust($batch->id, -1, 'PrivateReason');
        foreach (['/', '/medicines', '/medicines/1/listed'] as $path) {
            $this->get($path)->assertSee('Listed')->assertSee('In stock')->assertDontSee('HiddenDrug')->assertDontSee('PrivateCategory')->assertDontSee('PrivateSource')->assertDontSee('438.27')->assertDontSee('PrivateBatch')->assertDontSee('PrivateReason');
        }
        $this->get('/medicines/2/hiddendrug')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('hiddendrug');
        E::rows('website')->update(['availability' => 0]);
        $this->get('/')->assertSee('Listed')->assertDontSee('In stock')->assertDontSee('Unavailable');
        $this->get('/medicines')->assertSee('Listed')->assertDontSee('In stock')->assertDontSee('Unavailable');
    }

    public function test_private_documents_and_write_permissions()
    {
        $this->post('/admin/categories', ['name' => 'Blocked'])->assertRedirect('/login');
        $this->actingAs($this->admin);
        $data = ['name' => 'Owner', 'number' => 'ABC', 'type' => 'Retail', 'expires' => '2030-01-01', 'visible' => 1];
        foreach ([UploadedFile::fake()->create('code.php', 10, 'application/pdf'), UploadedFile::fake()->create('invalid.pdf', 1, 'text/plain'), UploadedFile::fake()->create('big.pdf', 4097, 'application/pdf')] as $document) {
            $this->post('/admin/licences', $data + compact('document'))->assertSessionHasErrors('document');
        }
        $this->assertDatabaseCount('licences', 0);
        $this->post('/admin/licences', $data + ['document' => UploadedFile::fake()->createWithContent('ok.pdf', "%PDF-1.4\n%%EOF")])->assertSessionHasNoErrors();
        $url = '/asset/licences/1/document';
        $this->assertStringContainsString('%PDF', $this->get($url)->streamedContent());
        Storage::put('key', 'never-read');
        E::rows('profile')->update(['logo' => 'uploads/../key']);
        $this->get('/asset/profile/1/logo')->assertNotFound()->assertDontSee('never-read');
        $this->post('/admin/logout');
        $this->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create());
        $this->get($url)->assertNotFound();
        $this->delete('/admin/licences/1')->assertForbidden();
        $this->post('/admin/categories', ['name' => 'Blocked'])->assertForbidden();
        $this->assertDatabaseCount('categories', 0);
        $this->assertDatabaseCount('licences', 1);
    }

    public function test_encrypted_restore_validates_before_replacement()
    {
        $this->actingAs($this->admin);
        $this->medicine();
        $this->post('/admin/backups/create')->assertRedirect();
        $path = Storage::files('backups')[0];
        $url = '/admin/backups/'.basename($path);
        $original = Storage::get($path);
        $this->assertStringNotContainsString('Listed', $original);
        $data = json_decode(decrypt($original), true);
        $this->assertSame('Listed', $data['medicines'][0]['name']);
        $hash = $this->admin->password;
        E::rows('medicines')->update(['name' => 'Changed']);
        $confirm = ['confirm' => 'RESTORE', 'current_password' => 'password'];
        $this->post($url, ['current_password' => 'wrong'] + $confirm)->assertSessionHasErrors('current_password');
        $this->assertDatabaseHas('medicines', ['name' => 'Changed']);
        $invalid = $data;
        $invalid['system'] = [];
        $broken = $data;
        unset($broken['medicines'][0]['name']);
        foreach ([$invalid, $broken, ['users' => []] + $data] as $payload) {
            Storage::put($path, encrypt(json_encode($payload)));
            $this->post($url, $confirm)->assertSessionHasErrors();
            $this->assertDatabaseHas('medicines', ['name' => 'Changed']);
        }
        Storage::put($path, $original);
        $this->post($url, $confirm)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medicines', ['name' => 'Listed']);
        $this->assertDatabaseHas('users', ['id' => 1, 'password' => $hash]);
    }
}
