<?php

namespace Tests\Feature;

use App\Models\Entry as E;
use App\Models\User;
use App\Services\Compliance as C;
use App\Services\Inventory;
use Dompdf\Dompdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\PharmacyCase;

class ComplianceTest extends PharmacyCase
{
    private function configure(array $options = []): void
    {
        $this->actingAs($this->admin)->post('/admin/compliance-settings', $options + ['pharmacy_type' => 'retail', 'show_mrp' => 1, 'stock_public' => 1, 'price_public' => 1])->assertSessionHasNoErrors();
    }

    private function medicine(string $name = 'Sample', bool $visible = true)
    {
        $group = E::rows('categories')->firstOrCreate(['name' => 'Skin care']);

        return E::rows('medicines')->create(['name' => $name, 'prescription' => 'Consult pharmacist', 'mrp' => '98.34', 'category_id' => $group->id, 'brand' => 'Leaf', 'manufacturer' => 'Demo Labs', 'generic' => 'Sample generic', 'visible' => $visible, 'active' => 1]);
    }

    private function capture(string $kind, array $selection): int
    {
        $this->post('/admin/publications/'.$kind, ['selection' => $selection, 'complete' => '1'])->assertSessionHasNoErrors()->assertRedirect();
        $id = DB::table('publications')->max('id');
        $this->get('/admin/'.C::PATHS[$kind].'?edition='.$id)->assertOk()->assertSeeText('Private preview');

        return $id;
    }

    private function publish(string $kind, int $id): void
    {
        $this->post("/admin/publications/$kind/$id")->assertSessionHasNoErrors()->assertRedirect('/admin/'.C::PATHS[$kind]);
    }

    public function test_upgrade_preserves_owner_cost_and_existing_prices(): void
    {
        $m = $this->medicine();
        $migration = require database_path('migrations/2026_12_28_000001_add_compliance.php');
        $migration->down();
        $this->assertFalse(\Schema::hasColumn('medicines', 'ptr'));
        E::rows('licences')->create(['name' => 'Historic owner', 'type' => 'Retail', 'number' => 'R1', 'expires' => '2032-01-01', 'visible' => 1]);
        Inventory::receive(['medicine_id' => $m->id, 'number' => 'LOT', 'purchased' => 7, 'manufactured' => '2025-01-01', 'expires' => '2032-01-01', 'mrp' => 99, 'cost' => 33.66]);
        $migration->up();
        $this->assertDatabaseHas('medicines', ['id' => $m->id, 'ptr' => null, 'ptc' => null, 'mrp' => 98.34]);
        $this->assertDatabaseHas('batches', ['cost' => 33.66, 'available' => 7]);
        $this->assertDatabaseHas('licences', ['name' => 'Historic owner', 'holder' => null, 'show_holder' => 0]);
        $this->get('/drug-licences')->assertOk()->assertDontSeeText('Historic owner');
        $this->get('/weekly-stock')->assertNotFound();
    }

    public function test_visibility_and_explicit_holder_are_separate_from_owner(): void
    {
        $this->configure(['show_type' => 1]);
        $l = E::rows('licences')->create(['name' => 'Internal label', 'type' => 'Retail', 'number' => 'DL-123', 'expires' => '2032-01-01', 'visible' => 1]);
        $p = E::rows('pharmacists')->create(['name' => 'Test pharmacist', 'qualification' => 'BPharm', 'registration' => 'REG-009', 'authority' => 'Test board', 'visible' => 1, 'photo' => 'uploads/'.str_repeat('a', 40).'.png']);
        $this->post('/admin/disclosures/'.$l->id, ['show_holder' => 1])->assertSessionHasErrors('holder');
        $this->post('/admin/disclosures/'.$l->id, ['holder' => 'Public Holder', 'show_holder' => 1])->assertSessionHasNoErrors();
        $this->get('/drug-licences')->assertOk()->assertSeeText('Public Holder')->assertSeeText('DL-123')->assertSeeText('Retail pharmacy')->assertDontSee('Hidden Owner')->assertDontSee('Internal label');
        $this->get('/pharmacists')->assertSee('REG-009')->assertSee('/asset/pharmacists/'.$p->id.'/photo');
        $l->update(['visible' => 0]);
        $p->update(['visible' => 0]);
        $this->get('/drug-licences')->assertDontSee('Public Holder')->assertDontSee('DL-123');
        $this->get('/pharmacists')->assertDontSee('REG-009');
        $this->assertDatabaseHas('profile', ['owner' => 'Hidden Owner']);
        $this->assertDatabaseHas('compliance_events', ['record' => 'licences #'.$l->id, 'user_id' => 1]);
    }

    public function test_review_versions_publication_times_and_history_controls(): void
    {
        $this->configure(['reminder_days' => 7]);
        $m = $this->medicine();
        $omit = $this->medicine('Withheld');
        $secret = $this->medicine('InternalOnly', false);
        Inventory::receive(['medicine_id' => $m->id, 'number' => 'SecretBatch', 'purchased' => 4321, 'manufactured' => '2025-01-01', 'expires' => today()->addYear()->toDateString(), 'mrp' => 99, 'cost' => 53.77]);
        $this->freezeTime();
        $first = $this->capture('stock', [$m->id => 'auto', $omit->id => C::STATUSES[3], $secret->id => 'auto']);
        $this->get('/weekly-stock')->assertNotFound();
        $this->assertDatabaseHas('publications', ['id' => $first, 'created_by' => 1, 'published_at' => null, 'created_at' => now('UTC')->toDateTimeString()]);
        $this->travel(2)->hours();
        $this->publish('stock', $first);
        $this->assertDatabaseHas('publications', ['id' => $first, 'published_by' => 1, 'published_at' => now('UTC')->toDateTimeString()]);
        $this->get('/weekly-stock?q=Sample')->assertOk()->assertSeeText('In Stock')->assertDontSee('4321')->assertDontSee('53.77')->assertDontSee('SecretBatch')->assertDontSee('Withheld')->assertDontSee('InternalOnly');
        $this->get('/weekly-stock?q=absent')->assertSeeText('No matching medicines');
        $this->configure(['quantities' => 1, 'stock_history' => 1, 'reminder_days' => 7]);
        $draft = $this->capture('stock', [$m->id => 'auto', $omit->id => 'Not Listed']);
        $this->get("/weekly-stock?edition=$draft")->assertNotFound();
        $this->publish('stock', $draft);
        $this->get('/weekly-stock')->assertSeeText('4321')->assertSeeText('Not Listed');
        $this->get("/weekly-stock?edition=$first")->assertOk()->assertDontSee('4321')->assertSeeText('Historical edition');
        $this->assertDatabaseHas('publications', ['previous_id' => $first, 'id' => $draft]);
        $this->post("/admin/publications/stock/$draft")->assertNotFound();
        $this->travel(8)->days();
        $this->get('/admin/compliance')->assertSeeText('Update due');
        $this->configure();
        $this->get('/weekly-stock')->assertDontSee('4321');
        $this->get("/weekly-stock?edition=$first")->assertNotFound();
        $m->update(['active' => 0]);
        $this->get('/weekly-stock')->assertDontSeeText('Sample');
    }

    public function test_price_validation_type_switch_pdf_search_and_sitemap(): void
    {
        $m = $this->medicine('Sample <script>alert(9)</script>');
        $this->configure(['pharmacy_type' => 'hospital', 'show_ptc' => 1, 'show_ptr' => 1]);
        $url = '/admin/pricing/'.$m->id;
        $valid = ['mrp' => '99.11', 'ptc' => '87.65', 'ptr' => '65.43'];
        foreach (['ptr', 'ptc', 'mrp'] as $k) {
            foreach (['-1', '1000000', '2.000', '1e3'] as $amount) {
                $this->post($url, [$k => $amount] + $valid)->assertSessionHasErrors($k);
            }
        }
        $this->post($url, $valid + ['cost' => 12, 'visible' => 0])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medicines', $valid + ['visible' => 1]);
        $this->assertDatabaseHas('compliance_events', ['event' => 'Updated', 'record' => 'medicines #'.$m->id]);
        $first = $this->capture('price', [$m->id => 1]);
        $this->get('/price-list')->assertNotFound();
        $this->get('/price-list.pdf')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('/price-list</loc>', false);
        $this->publish('price', $first);
        $this->get('/price-list?q=Leaf&group=Skin%20care')->assertOk()->assertSee('65.43')->assertSee('87.65')->assertSee('99.11')->assertDontSee('<script>alert(9)', false)->assertSee('rel="canonical" href="https://example.org/price-list"', false);
        $this->get('/price-list?group=Other')->assertDontSee('65.43');
        $this->get('/sitemap.xml')->assertSee('/price-list</loc>', false)->assertSee('/drug-licences</loc>', false);
        $this->assertStringStartsWith('%PDF', $this->get('/price-list.pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent());
        $this->post($url, ['ptr' => '60.00'] + $valid);
        $this->get('/price-list')->assertSee('65.43')->assertDontSee('60.00');
        $this->configure(['show_ptr' => 1, 'show_ptc' => 1]);
        $this->get('/price-list')->assertNotFound();
        $this->assertDatabaseHas('medicines', ['id' => $m->id, 'ptc' => 87.65, 'ptr' => 60]);
        $id = $this->capture('price', [$m->id => 1]);
        $this->publish('price', $id);
        $this->get('/price-list')->assertSee('99.11')->assertDontSee('60.00')->assertDontSee('87.65')->assertDontSee('PTR');
        $this->assertDatabaseCount('publications', 2);
        $this->configure(['price_public' => 0]);
        $this->get('/price-list.pdf')->assertNotFound();
    }

    public function test_private_documents_follow_up_access_and_upload_checks(): void
    {
        $this->configure();
        $data = ['kind' => 'Notice', 'inspected_on' => '2025-12-01', 'status' => 'Pending', 'notes' => 'staff-only-note'];
        foreach ([['bad.php', '%PDF-1.4'], ['bad.pdf', 'invalid'], ['bad.pdf', "%PDF-1.4\n/JavaScript\n%%EOF"]] as [$name,$content]) {
            $this->post('/admin/inspections', $data + ['document' => UploadedFile::fake()->createWithContent($name, $content)])->assertSessionHasErrors('document');
        }
        $this->assertDatabaseCount('inspections', 0);
        $pdf = new Dompdf;
        $pdf->loadHtml('<p>Static test fixture</p>');
        $pdf->render();
        $this->post('/admin/inspections', $data + ['document' => UploadedFile::fake()->createWithContent('notes.pdf', $pdf->output())])->assertSessionHasNoErrors();
        $doc = DB::table('inspections')->first();
        Storage::disk('local')->assertExists($doc->path);
        $path = '/admin/inspections/'.$doc->id;
        $this->get($path)->assertDownload();
        $this->post($path, ['status' => 'Closed', 'notes' => 'complete'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('compliance_events', ['event' => 'Follow-up changed']);
        $this->get('/asset/inspections/1/path')->assertNotFound();
        DB::table('inspections')->update(['path' => '../key']);
        $this->get($path)->assertNotFound();
        DB::table('inspections')->update(['path' => $doc->path]);
        $this->post('/admin/logout');
        $this->get($path)->assertRedirect('/login');
        $this->get('/')->assertDontSee('staff-only-note');
        $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
        $this->get('/admin/compliance-history')->assertForbidden();
    }

    public function test_access_controls_and_qr_destinations(): void
    {
        $this->post('/admin/publications/stock/1')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->post('/admin/publications/stock/1')->assertForbidden();
        $this->actingAs($this->admin);
        foreach (['compliance', 'disclosures', 'compliance-settings', 'pricing', 'price-list', 'weekly-stock', 'inspections', 'compliance-history'] as $page) {
            $this->get('/admin/'.$page)->assertOk();
        }
        foreach (['price-list', 'weekly-stock', 'medicines', 'pharmacy'] as $dest) {
            $this->get('/admin/qr?destination='.$dest)->assertViewHas('url', 'https://example.org/'.$dest);
        }
        foreach (['png', 'svg'] as $type) {
            $this->get('/admin/qr?destination=price-list&formatType='.$type.'&download=1')->assertOk()->assertDownload();
        }
        $this->get('/admin/qr?destination=outside')->assertNotFound();
        $this->get('/admin/inspections/9999')->assertNotFound();
        $this->post('/admin/publications/stock/9999')->assertNotFound();
        $this->delete('/admin/compliance_events/1')->assertNotFound();
    }

    public function test_restore_archives_publications_without_reusing_old_ids(): void
    {
        $this->configure(['stock_history' => 1]);
        $m = $this->medicine();
        $id = $this->capture('stock', [$m->id => 'auto']);
        $this->publish('stock', $id);
        $this->get('/weekly-stock')->assertSeeText('Out of Stock');
        $this->post('/admin/backups/create')->assertRedirect();
        $path = Storage::disk('local')->files('backups')[0];
        $data = json_decode(decrypt(Storage::disk('local')->get($path)), true);
        // Reconstruct the actual unversioned layout, without any v2 tables or files.
        $data = array_intersect_key($data, E::FIELDS);
        unset($data['medicines'][0]['ptr'],$data['medicines'][0]['ptc']);
        Storage::disk('local')->put($path, encrypt(json_encode($data)));
        $this->post('/admin/backups/'.basename($path), ['current_password' => 'password', 'confirm' => 'RESTORE'])->assertSessionHasNoErrors();
        $this->get('/weekly-stock')->assertNotFound();
        $this->configure(['stock_history' => 1]);
        $this->publish('stock', $this->capture('stock', [$m->id => 'auto']));
        $this->get('/weekly-stock?edition='.$id)->assertNotFound();
        $this->get('/admin/weekly-stock?edition='.$id)->assertOk();
        $this->assertDatabaseHas('compliance_events', ['event' => 'Restore suspended publications']);
    }

    public function test_concurrent_drafts_and_visibility_changes_require_review(): void
    {
        $this->configure();
        $m = $this->medicine();
        $first = $this->capture('stock', [$m->id => 'auto']);
        $stale = $this->capture('stock', [$m->id => 'Not Listed']);
        $this->publish('stock', $first);
        $this->post('/admin/publications/stock/'.$stale)->assertSessionHasErrors('publication');
        $this->post('/admin/publications/price', ['complete' => 1, 'picks' => json_encode([$m->id => '1'])])->assertSessionHasNoErrors();
        $draft = DB::table('publications')->max('id');
        $m->update(['visible' => 0]);
        $this->post('/admin/publications/price/'.$draft)->assertSessionHasErrors('publication');
        $this->get('/price-list.pdf')->assertNotFound();
        $this->get('/weekly-stock?edition='.$stale)->assertNotFound();
    }

    public function test_csrf_is_required_on_compliance_changes(): void
    {
        $this->actingAs($this->admin);
        $this->app->instance('env','local');
        try {
            $this->post('/admin/compliance-settings',['pharmacy_type' => 'retail'])->assertStatus(419);
        } finally {
            $this->app->instance('env','testing');
        }
    }
}
