<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use App\Services\Compliance;
use App\Services\Inventory;
use Dompdf\Dompdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\PharmacyCase;

class SnapshotTest extends PharmacyCase
{
    private const CONFIRM = ['confirm' => 'RESTORE', 'current_password' => 'password'];

    private function populate(): array
    {
        $this->actingAs($this->admin)->post('/admin/compliance-settings', [
            'pharmacy_type' => 'hospital', 'show_type' => 1, 'show_mrp' => 1, 'show_ptr' => 1, 'show_ptc' => 1,
            'price_public' => 1, 'stock_public' => 1, 'stock_history' => 1, 'reminder_days' => 7,
        ])->assertSessionHasNoErrors();
        $image = 'uploads/'.str_repeat('a', 40).'.png';
        Storage::put($image, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
        Entry::rows('pharmacists')->create(['name' => 'Pharmacist', 'authority' => 'Board', 'qualification' => 'BPharm', 'registration' => 'REG1', 'visible' => 1, 'photo' => $image]);
        $pdf = new Dompdf;
        $pdf->loadHtml('<p>Private test fixture</p>');
        $pdf->render();
        $bytes = $pdf->output();
        $licence = 'uploads/'.str_repeat('b', 40).'.pdf';
        Storage::put($licence, $bytes);
        Entry::rows('licences')->create(['name' => 'Label', 'number' => 'R1', 'expires' => '2031-01-01', 'type' => 'Retail', 'holder' => 'Reviewed holder', 'visible' => 1, 'show_holder' => 1, 'document' => $licence]);
        $this->post('/admin/inspections', ['kind' => 'Notice', 'inspected_on' => '2025-01-01', 'status' => 'Pending', 'notes' => 'Private follow up', 'document' => UploadedFile::fake()->createWithContent('note.pdf', $bytes)])->assertSessionHasNoErrors();
        $inspection = DB::table('inspections')->value('path');
        $group = Entry::rows('categories')->create(['name' => 'Skin']);
        $m = Entry::rows('medicines')->create(['category_id' => $group->id, 'name' => 'Sample', 'prescription' => 'Consult pharmacist', 'mrp' => '45.67', 'ptr' => '23.45', 'ptc' => '34.56', 'active' => 1, 'visible' => 1]);
        Inventory::receive(['medicine_id' => $m->id, 'number' => 'LOT', 'purchased' => 7, 'manufactured' => '2025-01-01', 'expires' => '2032-01-01', 'mrp' => 45.67, 'cost' => 12.34]);
        foreach (['stock' => 'auto', 'price' => '1'] as $kind => $choice) {
            for ($i = 0; $i < 3; $i++) {
                $id = Compliance::draft($kind, [$m->id => $choice]);
                if ($i < 2) {
                    Compliance::publish($kind, $id);
                }
            }
        }

        return compact('image', 'licence', 'inspection', 'bytes');
    }

    private function backup(): string
    {
        $this->post('/admin/backups/create')->assertSessionHasNoErrors();
        $this->assertCount(1, Storage::files('backups'));

        return Storage::files('backups')[0];
    }

    public function test_populated_round_trip_and_authenticated_downloads(): void
    {
        $f = $this->populate();
        $file = $this->backup();
        $url = '/admin/backups/'.basename($file);
        $bytes = Storage::get($file);
        foreach (['Private follow up', '%PDF', 'Reviewed holder', $f['inspection']] as $secret) {
            $this->assertStringNotContainsString($secret, $bytes);
        }
        $snapshot = json_decode(decrypt($bytes), true);
        $this->assertCount(3, $snapshot['_files']);
        $this->assertArrayNotHasKey('users', $snapshot);
        Storage::delete([$f['image'], $f['licence'], $f['inspection']]);
        DB::table('publications')->update(['previous_id' => null]);
        foreach (['publications', 'inspections', 'compliance_events', 'licences', 'pharmacists', 'transactions', 'batches', 'medicines', 'categories'] as $table) {
            DB::table($table)->delete();
        }
        DB::table('compliance_settings')->delete();
        $this->post($url, self::CONFIRM + ['restore_public' => 1])->assertSessionHasNoErrors();
        foreach (['compliance_settings', 'publications', 'inspections', 'licences', 'pharmacists', 'transactions', 'batches', 'medicines', 'categories'] as $table) {
            $this->assertSame($snapshot[$table], DB::table($table)->orderBy('id')->get()->map(fn ($r) => (array) $r)->all(), $table);
        }
        foreach ($snapshot['compliance_events'] as $event) {
            $this->assertSame($event, (array) DB::table('compliance_events')->find($event['id']));
        }
        foreach ($snapshot['_files'] as $path => $entry) {
            $this->assertSame($entry['sha256'], hash('sha256', Storage::get($path)));
        }
        $this->assertDatabaseHas('compliance_events', ['event' => 'Snapshot restored']);
        $this->get('/weekly-stock?edition=1')->assertOk()->assertSee('Sample');
        $this->get('/price-list')->assertOk()->assertSee('34.56')->assertDontSee('12.34')->assertDontSee('Private follow up');
        $this->get('/weekly-stock?edition=3')->assertNotFound();
        $this->assertSame($f['bytes'], $this->get('/admin/inspections/1')->assertDownload()->streamedContent());
        $this->post($url, self::CONFIRM)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('compliance_events', ['event' => 'Document downloaded']);
        $this->assertDatabaseCount('publications', 6);
        $this->post('/admin/logout');
        $this->get('/weekly-stock')->assertNotFound();
        $this->get('/price-list')->assertNotFound();
        $this->get('/admin/inspections/1')->assertRedirect('/login');
        $this->get('/asset/licences/1/document')->assertNotFound();
        $this->get('/storage/'.$f['inspection'])->assertNotFound();
        $this->get($url)->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->get('/admin/inspections/1')->assertForbidden();
        $this->post($url, self::CONFIRM)->assertForbidden();
    }

    public function test_recovery_preserves_a_legacy_pdf_without_reapplying_upload_checks(): void
    {
        $fixture = $this->populate();
        $path = $fixture['inspection'];
        $legacy = $fixture['bytes']."\n% legacy export marker\n";
        Storage::put($path, $legacy);
        $backup = $this->backup();
        Storage::delete($path);
        DB::table('inspections')->delete();
        $this->post('/admin/backups/'.basename($backup), self::CONFIRM)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inspections', ['path' => $path]);
        $this->assertSame($legacy, Storage::get($path));
    }

    public function test_invalid_manifests_files_and_relationships_fail_before_replacement(): void
    {
        $f = $this->populate();
        $file = $this->backup();
        $original = json_decode(decrypt(Storage::get($file)), true);
        Storage::delete($f['inspection']);
        DB::table('profile')->update(['name' => 'Current']);
        foreach ([
            function (&$d) {
                unset($d['compliance_events']);
            },
            function (&$d) {
                array_pop($d['publications']);
            },
            function (&$d) {
                $d['_manifest']['version'] = 3;
            },
            function (&$d) use ($f) {
                unset($d['_files'][$f['inspection']]);
            },
            function (&$d) use ($f) {
                $d['_files'][$f['inspection']]['content'] = base64_encode('changed');
            },
            function (&$d) use ($f) {
                $d['_files'][$f['inspection']] = ['sha256' => hash('sha256', 'bad'), 'content' => base64_encode('bad')];
            },
            function (&$d) {
                $d['inspections'][0]['path'] = '../installed';
            },
            function (&$d) {
                $d['inspections'][0]['user_id'] = 999;
            },
            function (&$d) {
                $d['publications'][1]['previous_id'] = 4;
            },
            function (&$d) {
                $d['compliance_settings'][0]['stock_id'] = 3;
            },
            function (&$d) {
                $d['compliance_events'][0]['event'] = 'Rewritten';
            },
        ] as $change) {
            $bad = $original;
            $change($bad);
            Storage::put($file, encrypt(json_encode($bad)));
            $this->post('/admin/backups/'.basename($file), self::CONFIRM)->assertSessionHasErrors();
            $this->assertDatabaseHas('profile', ['name' => 'Current']);
            Storage::assertMissing($f['inspection']);
        }
    }

    public function test_legacy_snapshot_requires_uploads_and_preserves_private_records(): void
    {
        $f = $this->populate();
        $file = $this->backup();
        $url = '/admin/backups/'.basename($file);
        $legacy = array_intersect_key(json_decode(decrypt(Storage::get($file)), true), Entry::FIELDS);
        unset($legacy['medicines'][0]['ptr'], $legacy['medicines'][0]['ptc'], $legacy['licences'][0]['holder'], $legacy['licences'][0]['show_holder']);
        Storage::put($file, encrypt(json_encode($legacy)));
        DB::table('profile')->update(['name' => 'Later']);
        Storage::delete($f['licence']);
        $this->post($url, self::CONFIRM)->assertSessionHasErrors();
        $this->assertDatabaseHas('profile', ['name' => 'Later']);
        Storage::put($f['licence'], $f['bytes']);
        $this->post($url, self::CONFIRM + ['restore_public' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('profile', ['name' => 'Example']);
        $this->assertDatabaseHas('licences', ['holder' => null, 'show_holder' => 0]);
        $this->assertDatabaseHas('medicines', ['ptr' => null, 'ptc' => null]);
        $this->assertDatabaseCount('publications', 6);
        $this->assertDatabaseHas('inspections', ['path' => $f['inspection']]);
        $this->assertDatabaseHas('compliance_settings', ['stock_public' => 0, 'price_public' => 0, 'generation' => 2]);
        $this->assertSame($f['bytes'], Storage::get($f['inspection']));
    }

    public function test_missing_upload_and_symlinks_prevent_partial_backups(): void
    {
        $f = $this->populate();
        Storage::delete($f['inspection']);
        $this->post('/admin/backups/create')->assertSessionHasErrors();
        $this->assertSame([], Storage::files('backups'));
        symlink(Storage::path($f['licence']), Storage::path($f['inspection']));
        $this->post('/admin/backups/create')->assertSessionHasErrors();
        $this->assertSame([], Storage::files('backups'));
    }

    public function test_database_failure_cleans_staged_files_and_collision_does_not_overwrite(): void
    {
        $f = $this->populate();
        $file = $this->backup();
        $url = '/admin/backups/'.basename($file);
        $original = Storage::get($file);
        Storage::delete($f['image']);
        Storage::put($f['inspection'], 'unrelated');
        DB::table('profile')->update(['name' => 'Current']);
        $bad = json_decode(decrypt($original), true);
        $bad['categories'][] = ['id' => 2] + $bad['categories'][0]; // Duplicate unique category name.
        $bad['_manifest']['counts']['categories']++;
        Storage::put($file, encrypt(json_encode($bad)));
        $this->post($url, self::CONFIRM)->assertSessionHasErrors();
        $this->assertDatabaseHas('profile', ['name' => 'Current']);
        $this->assertDatabaseHas('publications', ['id' => 2, 'previous_id' => 1]);
        Storage::assertMissing($f['image']);
        $this->assertSame([$f['inspection']], Storage::files('inspections'));
        Storage::put($file, $original);
        $this->post($url, self::CONFIRM)->assertSessionHasNoErrors();
        $this->assertSame('unrelated', Storage::get($f['inspection']));
        $this->assertSame($f['bytes'], Storage::get(DB::table('inspections')->value('path')));
    }
}
