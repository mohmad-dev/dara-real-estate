<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('viewings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('listing_id')->nullable()->constrained('listings')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('inquiry_id')->nullable()->constrained('inquiries')->nullOnDelete();
            $table->foreignId('agent_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('scheduled_at')->index();
            $table->timestampTz('rescheduled_from')->nullable();
            $table->string('status', 24)->default('scheduled')->index();
            $table->text('customer_feedback')->nullable();
            $table->text('agent_notes')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();

            $table->index('property_id');
            $table->index('listing_id');
            $table->index('customer_id');
            $table->index('inquiry_id');
            $table->index('agent_id');
        });

        DB::statement("ALTER TABLE viewings ADD CONSTRAINT viewings_status_chk CHECK (status IN ('scheduled', 'confirmed', 'completed', 'cancelled', 'no_show'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('viewings');
    }
};
