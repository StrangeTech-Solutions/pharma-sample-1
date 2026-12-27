<?php

namespace Tests\Feature;

use App\Models\Entry as E;
use App\Models\User;
use App\Services\Inventory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\PharmacyCase;

class AcceptanceTest extends PharmacyCase
{
    public function test_catalogue_metadata_distinguishes_pages_and_search(): void
    {
        E::rows('seo')->update(['description' => 'Store summary']);
        $this->get('/')->assertSee('name="description" content="Store summary"', false);
        $this->get('/medicines')->assertSee('<title>Medicines · Example</title>', false)
            ->assertSee('content="Medicines · Example — Store summary"', false);
        $this->get('/medicines?page=2')->assertSee('<title>Medicines · Page 2 · Example</title>', false)
            ->assertSee('href="https://example.org/medicines?page=2"', false);
        $this->get('/medicines?q=test')->assertSee('<title>Search results · Medicines · Example</title>', false)
            ->assertSee('noindex,follow')->assertSee('href="https://example.org/medicines"', false);
    }

    public function test_manage_lists_and_protected_records(): void
    {
        $this->actingAs($this->admin);
        $records = [
            'categories' => ['name' => 'OTC'],
            'medicines' => ['name' => 'Listed', 'category_id' => 1, 'prescription' => 'Consult pharmacist', 'visible' => 1, 'active' => 1, 'mrp' => '999999.99'],
            'pharmacists' => ['name' => 'A', 'registration' => 'REG', 'authority' => 'Council', 'qualification' => 'Degree'],
            'licences' => ['name' => 'Owner', 'number' => 'LIC', 'type' => 'Retail', 'expires' => '2030-01-01'],
            'pages' => ['slug' => 'news', 'description' => 'New hours'],
            'media' => ['name' => 'Photo', 'image' => UploadedFile::fake()->image('qa.png')],
        ];
        foreach ($records as $table => $fields) {
            $url = "/admin/$table";
            $this->get($url)->assertOk();
            $this->post($url, [])->assertSessionHasErrors();
            $this->post($url, $fields)->assertSessionHasNoErrors();
            $id = E::rows($table)->max('id');
            $records[$table] = $id;
            $this->get("$url/$id")->assertOk();
            $key = $table === 'pages' ? 'description' : 'name';
            unset($fields['image']);
            $this->post("$url/$id", [$key => 'Revised'] + $fields)->assertSessionHasNoErrors();
            $this->assertDatabaseHas($table, ['id' => $id, $key => 'Revised']);
            if (in_array($table, ['categories', 'pharmacists', 'pages'])) {
                $this->post($url, [$key => 'Revised'] + $fields)->assertSessionHasErrors();
            }
            $this->get("$url?q=Revised")->assertViewHas('rows', fn ($rows) => $rows->total() === 1);
        }
        $this->get('/news')->assertSee('Revised');
        $this->get('/medicines/1/revised')->assertOk();
        $this->get('/medicines?category_id=1')->assertSee('Revised');
        $this->delete('/admin/categories/1')->assertSessionHasErrors();
        foreach (array_reverse($records) as $table => $id) {
            $this->delete("/admin/$table/$id")->assertSessionHasNoErrors();
            $this->assertDatabaseMissing($table, ['id' => $id]);
        }
        $this->get('/medicines/1/revised')->assertNotFound();
        $this->get('/news')->assertNotFound();
        foreach (['transactions', 'activity', 'system', 'profile', 'seo', 'website', 'theme'] as $table) {
            $this->delete("/admin/$table/1")->assertForbidden();
        }
        $this->assertGreaterThan(15, E::rows('activity')->count());
        $this->get('/admin/activity?page=2')->assertViewHas('rows', fn ($rows) => $rows->count() > 0);
        $this->actingAs(User::factory()->create());
        foreach (array_keys(E::FIELDS) as $table) {
            $this->get("/admin/$table")->assertForbidden();
            $this->post("/admin/$table", [])->assertForbidden();
            $this->delete("/admin/$table/1")->assertForbidden();
        }
    }

    public function test_account_settings_and_public_logo(): void
    {
        $this->actingAs($this->admin);
        $input = ['name' => 'Admin', 'email' => 'qa@example.org', 'password' => 'LongSecret!234', 'password_confirmation' => 'LongSecret!234'];
        $this->post('/admin/account', $input + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post('/admin/account', $input + ['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check($input['password'], $this->admin->fresh()->password));
        $this->post('/admin/logout');
        $this->post('/login', ['email' => $input['email'], 'password' => $input['password']])->assertRedirect('/admin');
        $this->post('/admin/profile/1', ['logo' => UploadedFile::fake()->image('qa.png')] + E::rows('profile')->first()->toArray())->assertSessionHasNoErrors();
        $this->post('/admin/system/1', ['threshold' => 5, 'timezone' => 'UTC', 'public_url' => 'https://store.example.org'])->assertSessionHasNoErrors();
        $this->post('/admin/seo/1', ['social_title' => 'Our store'])->assertSessionHasNoErrors();
        $this->post('/admin/theme/1', ['name' => 'classic'])->assertSessionHasNoErrors();
        $this->post('/admin/website/1', ['name' => 'Our site'])->assertSessionHasNoErrors();
        $this->post('/admin/logout');
        $this->get('/')->assertSee('/asset/profile/1/logo')->assertSee('Our store')->assertSee('Our site')->assertSee('https://store.example.org/');
        $this->get('/asset/profile/1/logo')->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_ledger_alerts_and_snapshot_round_trip(): void
    {
        $this->actingAs($this->admin);
        E::rows('categories')->create(['name' => 'OTC']);
        E::rows('medicines')->create(['name' => 'QA', 'category_id' => 1, 'prescription' => 'Consult pharmacist', 'manufacturer' => 'Maker']);
        $this->get('/admin/medicines?manufacturer=Other&category_id=1')->assertViewHas('rows', fn ($rows) => $rows->total() === 0);
        $batch = ['medicine_id' => 1, 'manufactured' => '2020-01-01', 'expires' => today()->addDays(10)->toDateString(), 'number' => 'B1', 'purchased' => 5, 'mrp' => '999999.99', 'cost' => '0.01'];
        $this->post('/admin/batches', $batch)->assertSessionHasNoErrors();
        $this->post('/admin/batches', $batch)->assertSessionHasErrors();
        $this->post('/admin/adjust/1', ['change' => 0, 'reason' => 'Count'])->assertSessionHasErrors();
        Inventory::adjust(1, 2, 'Count');
        Inventory::adjust(1, -4, 'Count');
        $this->assertDatabaseCount('transactions', 3);
        $this->get('/admin')->assertViewHas('stats', fn ($s) => $s['Low stock'] === 1 && $s['In stock'] === 1)->assertViewHas('batches', fn ($b) => $b->count() === 1);
        $this->post('/admin/backups/create')->assertSessionHasNoErrors();
        $file = Storage::files('backups')[0];
        $url = '/admin/backups/'.basename($file);
        $bytes = Storage::get($file);
        $this->get($url)->assertDownload();
        Inventory::adjust(1, 4, 'After backup');
        E::rows('system')->update(['threshold' => 42]);
        E::rows('profile')->update(['name' => 'Change']);
        E::rows('medicines')->update(['name' => 'Change']);
        $confirm = ['confirm' => 'RESTORE', 'current_password' => 'password'];
        Storage::put($file, substr($bytes, 0, 30));
        $this->post($url, $confirm)->assertSessionHasErrors();
        $this->assertDatabaseHas('batches', ['available' => 7]);
        // Exercise rollback after replacement has started, using a missing parent.
        $invalid = json_decode(decrypt($bytes), true);
        $invalid['batches'][0]['medicine_id'] = 999;
        Storage::put($file, encrypt(json_encode($invalid)));
        $this->post($url, $confirm)->assertSessionHasErrors();
        $this->assertDatabaseHas('batches', ['available' => 7]);
        $this->assertDatabaseHas('profile', ['name' => 'Change']);
        $this->assertDatabaseCount('transactions', 4);
        Storage::put($file, $bytes);
        $this->post($url, $confirm)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('profile', ['name' => 'Example']);
        $this->assertDatabaseHas('medicines', ['name' => 'QA']);
        $this->assertDatabaseHas('system', ['threshold' => 3]);
        $this->assertDatabaseHas('batches', ['available' => 3, 'cost' => '0.01', 'mrp' => '999999.99']);
        $this->assertDatabaseCount('transactions', 3);
        $this->assertSame([$file], Storage::files('backups'));
        $this->post('/admin/logout');
        $this->get($url)->assertRedirect('/login');
    }
}
