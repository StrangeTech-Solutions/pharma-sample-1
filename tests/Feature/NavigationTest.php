<?php

namespace Tests\Feature;

use App\Models\Entry;
use Tests\PharmacyCase;

class NavigationTest extends PharmacyCase
{
    public function test_categories_only_count_published_medicines(): void
    {
        $this->get('/categories')->assertOk()->assertSeeText('No published categories yet');
        $public = Entry::rows('categories')->create(['name' => 'Everyday care']);
        $hidden = Entry::rows('categories')->create(['name' => 'Private group']);
        foreach ([[$public, true, true], [$public, false, true], [$hidden, true, false]] as [$group, $active, $visible]) {
            Entry::rows('medicines')->create([
                'category_id' => $group->id, 'name' => 'Sample', 'active' => $active,
                'visible' => $visible, 'prescription' => 'Consult pharmacist',
            ]);
        }
        $this->get('/')->assertSee('href="/categories"', false)->assertDontSee('href="/#categories"', false);
        $this->get('/categories')->assertOk()->assertSeeText('Everyday care')->assertSeeText('1 medicine')
            ->assertDontSeeText('Private group')->assertSee('href="/medicines?category_id='.$public->id.'"', false);
        $this->get('/sitemap.xml')->assertSee('https://example.org/categories');
    }

    public function test_alerts_are_private_and_can_be_filtered(): void
    {
        $this->get('/admin/alerts')->assertRedirect('/login');
        $this->actingAs($this->admin)->get('/admin/alerts')->assertOk()->assertSeeText('No medicines are running low');
        $category = Entry::rows('categories')->create(['name' => 'Essentials']);
        $medicine = Entry::rows('medicines')->create(['name' => 'Sample', 'category_id' => $category->id, 'prescription' => 'Consult pharmacist']);
        foreach ([-1, 60, 61] as $days) {
            Entry::rows('batches')->create([
                'medicine_id' => $medicine->id, 'number' => 'Lot'.$days, 'purchased' => 1, 'available' => 1,
                'manufactured' => '2020-01-01', 'expires' => today()->addDays($days)->toDateString(), 'mrp' => 10, 'cost' => 5,
            ]);
        }
        $this->get('/admin')->assertSee('href="/admin/alerts"', false)->assertSee('href="/admin/alerts?type=low"', false);
        $this->get('/admin/alerts?type=low')->assertOk()->assertSeeText('2 left')->assertDontSeeText('Lot60');
        $this->get('/admin/alerts?type=expiry')->assertOk()->assertSeeText('Lot-1')->assertSeeText('Lot60')
            ->assertDontSeeText('Lot61')->assertDontSeeText('2 left');
    }
}
