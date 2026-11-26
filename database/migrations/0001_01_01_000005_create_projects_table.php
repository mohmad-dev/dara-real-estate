<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();
            $table->string('name_ar', 200);
            $table->string('developer_name', 200)->nullable();
            $table->string('slug', 200)->unique();
            $table->text('description_ar')->nullable();
            $table->smallInteger('delivery_year')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();

            $table->index('location_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
