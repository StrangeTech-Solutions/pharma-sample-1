<?php

namespace Tests\Feature;

use App\Http\Controllers\Product;
use App\Models\Entry;
use Tests\PharmacyCase;

class ProductTest extends PharmacyCase
{
    public function test_pharmacy_owns_root_and_legacy_homepage_links_redirect(): void
    {
        Entry::rows('seo')->update(['social_title' => 'Pharmacy only title']);
        $root = $this->get('/')->assertOk()->assertViewIs('themes.classic.site')
            ->assertSee('<h1>Example</h1>', false)->assertDontSee('Hidden Owner')
            ->assertSee('Pharmacy only title')->assertSee('action="/medicines"', false)
            ->assertDontSee('Download PharmaComply')->assertDontSee('/docs/')->assertDontSee('/downloads/')
            ->assertSee('rel="canonical" href="https://example.org/"', false)
            ->assertSee('property="og:url" content="https://example.org/"', false);
        $this->assertSame(1, substr_count($root->getContent(), 'rel="canonical"'));
        $this->get('/pharmacy')->assertStatus(301)->assertRedirect('/');
        $this->get('/home')->assertRedirect('/');
        $map = $this->get('/sitemap.xml')->assertOk()->assertDontSee('/pharmacy</loc>', false)->getContent();
        foreach (['', 'medicines', 'pharmacists', 'contact'] as $path) {
            $this->assertSame(1, substr_count($map, "<loc>https://example.org/$path</loc>"));
        }
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('href="/pharmacy"', false);
        $this->get('/admin/qr')->assertViewHas('url', 'https://example.org/pharmacy');
        $this->get('/admin/qr?catalogue=1')->assertViewHas('url', 'https://example.org/medicines');
        $this->post('/admin/pages', ['slug' => 'pharmacy', 'description' => 'Collision'])->assertSessionHasErrors();
    }

    public function test_homepage_respects_profile_visibility_and_configured_services(): void
    {
        Entry::rows('profile')->update([
            'description' => 'A local pharmacy', 'hours' => 'Weekdays 9 to 5',
            'maps' => 'https://example.org/directions', 'instagram' => 'https://example.org/social',
            'show_address' => 0, 'show_contact' => 0,
        ]);
        $this->get('/')->assertOk()->assertSeeText('A local pharmacy')->assertSeeText('Weekdays 9 to 5')
            ->assertDontSee('Street')->assertDontSee('example.org/directions')->assertDontSee('example.org/social')
            ->assertDontSee('office@example.org')->assertDontSee('12345678')->assertDontSee('Our services');

        Entry::rows('pages')->create(['slug' => 'services', 'description' => 'Collection by appointment']);
        Entry::rows('profile')->update(['show_address' => 1, 'show_contact' => 1]);
        $this->get('/')->assertOk()->assertSeeText('Collection by appointment')->assertSeeText('Street')
            ->assertSee('example.org/directions')->assertSee('example.org/social')
            ->assertSee('mailto:office@example.org')->assertSee('tel:12345678')->assertDontSee('Hidden Owner');
    }

    public function test_only_reviewed_resources_are_served_after_setup(): void
    {
        $this->get('/docs/installation')->assertOk()->assertSee('Installation and updates');
        $this->get('/docs/license')->assertOk()->assertSee('MIT License');
        foreach (['admin', 'classic', 'dark', 'mobile', 'welcome'] as $image) {
            $this->get("/previews/$image.png")->assertOk()->assertHeader('Content-Type', 'image/png');
        }
        foreach (['/docs/.env', '/docs/composer.json', '/downloads/.env', '/downloads/PharmaComply.zip', '/previews/installed.png', '/product', '/landing', '/marketing'] as $path) {
            $this->get($path)->assertNotFound();
        }
        config(['installed' => false]);
        foreach (['/', '/pharmacy', '/downloads/'.Product::ARCHIVE, '/previews/admin.png', '/docs/license'] as $path) {
            $this->get($path)->assertRedirect('/install');
        }
    }

    public function test_release_build_and_its_checksum_match(): void
    {
        $file = Product::ARCHIVE;
        if (! is_file(base_path('dist/'.$file))) {
            $this->get('/')->assertDontSee('/downloads/'.$file);
            $this->get('/downloads/'.$file)->assertNotFound();

            return;
        }
        foreach ([$file, $file.'.sha256'] as $asset) {
            $response = $this->get('/downloads/'.$asset)->assertDownload($asset);
            $this->assertSame(realpath(base_path('dist/'.$asset)), $response->baseResponse->getFile()->getRealPath());
        }
        $this->assertSame(hash_file('sha256', base_path('dist/'.$file)), substr(file_get_contents(base_path('dist/'.$file.'.sha256')), 0, 64));
    }
}
