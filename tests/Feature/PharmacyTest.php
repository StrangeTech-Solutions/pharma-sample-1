<?php

namespace Tests\Feature;

use App\Models\Entry as E;
use App\Models\User;
use App\Services\Inventory;
use App\Services\Setup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\PharmacyCase;

class PharmacyTest extends PharmacyCase
{
    public function test_installer()
    {
        $this->get('/install')->assertNotFound();
        config(['installed' => false]);
        $this->get('/')->assertRedirect('/install');
        $this->get('/install')->assertOk()->assertDontSee('name="code"', false);
        $this->approveInstaller();
        $this->post('/install', ['step' => 3])->assertStatus(409);
        $this->post('/install', ['step' => 1])->assertSessionHas('step', 2);
        $this->get('/install')->assertSee('PASS');
        $this->withSession(['step' => 5])->post('/install', ['step' => 5, 'name' => 'Test', 'email' => 'a@example.com', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
    }

    public function test_auth()
    {
        $this->get('/admin/backups')->assertRedirect('/login');
        $this->post('/login', ['email' => $this->admin->email, 'password' => 'bad'])->assertSessionHasErrors();
        $this->post('/login', ['email' => $this->admin->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->post('/admin/logout')->assertRedirect();
        $this->assertGuest();
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_views()
    {
        foreach (['/', '/pharmacists', '/medicines', '/contact', '/about', '/terms', '/privacy', '/disclaimer', '/robots.txt', '/sitemap.xml', '/login'] as $path) {
            $this->get($path)->assertOk()->assertDontSee('Hidden Owner');
        }
        $this->actingAs($this->admin);
        foreach ([...array_keys(E::FIELDS), 'qr', 'backups', 'account', 'medicines/new', 'batches/new'] as $path) {
            $this->get('/admin/'.$path)->assertOk();
        }
        foreach (['png', 'svg'] as $format) {
            $this->get('/admin/qr?formatType='.$format)->assertOk()->assertHeader('Content-Type', $format === 'png' ? 'image/png' : 'image/svg+xml');
        }
    }

    public function test_management()
    {
        $this->actingAs($this->admin);
        $this->post('/admin/profile/1', ['name' => 'Updated'] + E::rows('profile')->first()->toArray())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('profile', ['name' => 'Updated']);
        $this->post('/admin/media', ['name' => 'bad', 'image' => UploadedFile::fake()->create('bad.php', 10, 'text/plain')])->assertSessionHasErrors('image');
        foreach (['pharmacists' => ['name' => 'One', 'registration' => 'ABC', 'authority' => 'Council', 'qualification' => 'B'], 'licences' => ['name' => 'One', 'number' => '12', 'type' => 'A', 'expires' => '2030-01-01'], 'categories' => ['name' => 'One']] as $table => $data) {
            $this->post("/admin/$table", $data)->assertSessionHasNoErrors();
            $this->post("/admin/$table/1", ['name' => 'Two'] + $data)->assertSessionHasNoErrors();
            $this->assertDatabaseHas($table, ['name' => 'Two']);
            $this->delete("/admin/$table/1");
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_stock()
    {
        $this->actingAs($this->admin);
        $this->post('/admin/categories', ['name' => 'A']);
        $data = ['name' => 'Sample', 'prescription' => 'Prescription required', 'active' => 1, 'category_id' => 1];
        $this->post('/admin/medicines', $data)->assertSessionHasNoErrors();
        $this->get('/medicines/1/sample')->assertNotFound();
        $this->post('/admin/medicines/1', $data + ['visible' => 1])->assertSessionHasNoErrors();
        $batch = ['medicine_id' => 1, 'manufactured' => '2020-01-01', 'purchased' => 5, 'mrp' => '30', 'cost' => '19.95'];
        foreach (['2022-01-01', today()->addYear()->toDateString()] as $i => $expires) {
            $this->post('/admin/batches', $batch + ['expires' => $expires, 'number' => 'B'.$i])->assertSessionHasNoErrors();
        }
        $m = E::rows('medicines')->first();
        $this->assertSame(5, $m->stock());
        $this->get('/medicines/1/sample')->assertSee('In stock')->assertDontSee('19.95');
        $this->post('/admin/adjust/2', ['change' => -6, 'reason' => 'Test'])->assertSessionHasErrors('change');
        Inventory::adjust(2, -5, 'Count');
        $this->assertDatabaseCount('transactions', 3);
        $this->get('/medicines')->assertSee('Unavailable');
        $this->delete('/admin/medicines/1')->assertSessionHasErrors();
        $this->assertDatabaseCount('medicines', 1);
    }

    public function test_interrupted_install_and_requirements()
    {
        config(['installed' => false, 'app.debug' => true]);
        $this->approveInstaller();
        $this->withSession(['step' => 2])->post('/install', ['step' => 2])->assertSessionHasErrors();
        $this->assertSame(2, session('step'));
        config(['app.debug' => false]);
        file_put_contents(Setup::path('pending'), 'unfinished');
        $this->get('/install')->assertStatus(409)->assertSee('installation lock')->assertDontSee('unfinished');
        $this->assertFileDoesNotExist(Setup::path());
    }

    public function test_csv_and_assets()
    {
        $this->actingAs($this->admin);
        $this->post('/admin/categories', ['name' => 'Sample']);
        $csv = $this->get('/admin/medicines/csv')->streamedContent();
        $line = 'Name,Brand,Generic,Composition,Company,1,Info,Tablet,1,Consult pharmacist,5,1,1,0';
        $this->post('/admin/medicines/csv', ['csv' => UploadedFile::fake()->createWithContent('catalogue.csv', $csv.$line)])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medicines', ['name' => 'Name']);
        $this->delete('/admin/medicines/1')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('medicines', 0);
        $this->post('/admin/media', ['name' => 'Private', 'image' => UploadedFile::fake()->image('sample.png')])->assertSessionHasNoErrors();
        $this->get('/asset/media/1/image')->assertOk();
        $this->post('/admin/logout');
        $this->get('/asset/media/1/image')->assertNotFound();
    }

    public function test_backup()
    {
        $this->actingAs($this->admin)->post('/admin/backups/create')->assertRedirect();
        $file = basename(Storage::files('backups')[0]);
        E::rows('categories')->create(['name' => 'Extra']);
        $this->post('/admin/backups/'.$file, ['current_password' => 'password', 'confirm' => 'RESTORE'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('categories', 0);
        Storage::put('backups/'.$file, 'broken');
        $this->post('/admin/backups/'.$file, ['current_password' => 'password', 'confirm' => 'RESTORE'])->assertSessionHasErrors();

    }
}
