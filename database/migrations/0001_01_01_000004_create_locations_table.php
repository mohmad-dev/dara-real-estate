<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('type', 24)->index();
            $table->string('name_ar', 150);
            $table->string('name_normalized', 150);
            $table->string('slug', 150);
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();

            $table->index('parent_id');
            $table->unique(['parent_id', 'slug'], 'locations_parent_slug_unique');
        });

        DB::statement("ALTER TABLE locations ADD CONSTRAINT locations_type_chk CHECK (type IN ('governorate', 'city', 'district', 'zone'))");
        DB::statement('CREATE UNIQUE INDEX locations_root_slug_unique ON locations (slug) WHERE parent_id IS NULL');
        DB::statement('CREATE INDEX locations_name_trgm_idx ON locations USING gin (name_normalized gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
