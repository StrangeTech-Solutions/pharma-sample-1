<?php

namespace Tests\Unit;

use App\Models\Entry;
use PHPUnit\Framework\TestCase;

class SchemaTest extends TestCase
{
    public function test_required_relationships_are_in_schema()
    {
        $this->assertSame(['categories', true], Entry::fields('medicines')['category_id']);
        $this->assertSame(['medicines', true], Entry::fields('batches')['medicine_id']);
    }
}
