<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('licences', function (Blueprint $t) {
            // A legacy licence name may have been copied from the owner by setup.
            $t->string('holder')->nullable();
            $t->boolean('show_holder')->default(false);
        });
        Schema::table('medicines', function (Blueprint $t) {
            $t->decimal('ptr', 8, 2)->nullable();
            $t->decimal('ptc', 8, 2)->nullable();
        });
        Schema::create('compliance_settings', function (Blueprint $t) {
            $t->unsignedTinyInteger('id')->primary();
            $t->string('pharmacy_type', 16)->nullable();
            foreach (['show_type', 'stock_public', 'stock_history', 'quantities', 'price_public', 'show_mrp', 'show_ptr', 'show_ptc'] as $key) {
                $t->boolean($key)->default(false);
            }
            $t->unsignedSmallInteger('reminder_days')->nullable();
            $t->unsignedInteger('generation')->default(1);
            $t->unsignedBigInteger('stock_id')->nullable();
            $t->unsignedBigInteger('price_id')->nullable();
            $t->dateTime('updated_at')->nullable();
        });
        DB::table('compliance_settings')->insert(['id' => 1]);
        Schema::create('publications', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 10);
            $t->unsignedInteger('generation');
            $t->foreignId('previous_id')->nullable()->constrained('publications');
            $t->json('payload');
            $t->foreignId('created_by')->constrained('users');
            $t->dateTime('created_at');
            $t->foreignId('published_by')->nullable()->constrained('users');
            $t->dateTime('published_at')->nullable();
            $t->index(['kind', 'generation', 'published_at']);
        });
        Schema::create('compliance_events', function (Blueprint $t) {
            $t->id();
            $t->string('event')->index();
            $t->string('record')->index();
            $t->foreignId('user_id')->constrained('users');
            $t->json('details');
            $t->dateTime('created_at');
        });
        Schema::create('inspections', function (Blueprint $t) {
            $t->id();
            $t->date('inspected_on')->index();
            $t->string('kind', 32);
            $t->string('status', 32)->index();
            $t->text('notes')->nullable();
            $t->string('path')->unique();
            $t->foreignId('user_id')->constrained('users');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['inspections', 'compliance_events', 'publications', 'compliance_settings'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('medicines', fn (Blueprint $t) => $t->dropColumn(['ptr', 'ptc']));
        Schema::table('licences', fn (Blueprint $t) => $t->dropColumn(['holder', 'show_holder']));
    }
};
