<?php

use App\Models\SchemaV1;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use SchemaV1;

    public function up(): void
    {
        foreach (self::FIELDS as $table => $fields) {
            Schema::create($table, function ($t) use ($table) {
                $t->id();
                foreach (self::fields($table) as $key => [$type,$required]) {
                    $column = match ($type) {
                        'int' => 'unsignedInteger','signed' => 'integer','money' => 'decimal','text' => 'text','date' => 'date','bool' => 'boolean',default => 'string'
                    };
                    if (in_array($type, ['categories', 'medicines', 'batches'])) {
                        $t->foreignId($key)->constrained($type)->restrictOnDelete();

                        continue;
                    }
                    $c = $type === 'money' ? $t->decimal($key, 8, 2) : $t->$column($key);
                    if (! $required) {
                        $c->nullable();
                    }
                    if (in_array($key, ['name', 'expires', 'manufacturer'])) {
                        $c->index();
                    }
                }
                if ($table === 'batches') {
                    $t->unsignedInteger('available')->default(0);
                    $t->unique(['medicine_id', 'number']);
                }
                foreach (['categories' => 'name', 'pages' => 'slug', 'pharmacists' => 'registration'] as $k => $v) {
                    if ($table === $k) {
                        $t->unique($v);
                    }
                }
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse(array_keys(self::FIELDS)) as $name) {
            Schema::dropIfExists($name);
        }
    }
};
