<?php

namespace Database\Seeders;

use App\Models\Entry;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Entry::rows('theme')->firstOrCreate(['name' => 'classic']);
        Entry::rows('seo')->firstOrCreate([]);
        foreach (['about' => 'Explore our pharmacy, registered team and medicine directory.', 'contact' => 'Contact the pharmacy for hours and availability.', 'privacy' => 'This directory uses session cookies for site operation. Contact the pharmacy about privacy requests.', 'terms' => 'This catalogue is for reference only. No orders or prescriptions are accepted online.', 'disclaimer' => 'This directory does not provide medical advice. Consult a qualified professional.'] as $slug => $description) {
            Entry::rows('pages')->firstOrCreate(compact('slug'), compact('description'));
        }
    }
}
