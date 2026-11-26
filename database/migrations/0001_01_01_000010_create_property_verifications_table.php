<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_verifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('verified_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('trigger_type', 32);
            $table->string('previous_availability_status', 32);
            $table->string('resulting_availability_status', 32);
            $table->string('verification_method', 32);
            $table->text('notes')->nullable();
            $table->timestampTz('verified_at');
            $table->timestampTz('next_due_at');
            $table->timestampTz('created_at')->useCurrent();

            $table->index('property_id');
            $table->index('verified_by_user_id');
            $table->index('verified_at');
        });

        DB::statement("ALTER TABLE property_verifications ADD CONSTRAINT property_verifications_trigger_chk CHECK (trigger_type IN ('initial_review', 'scheduled_30_day', 'post_reservation_release', 'manual_check', 'owner_request'))");
        DB::statement("ALTER TABLE property_verifications ADD CONSTRAINT property_verifications_prev_status_chk CHECK (previous_availability_status IN ('available', 'reserved', 'pending_verification', 'sold', 'rented'))");
        DB::statement("ALTER TABLE property_verifications ADD CONSTRAINT property_verifications_res_status_chk CHECK (resulting_availability_status IN ('available', 'reserved', 'pending_verification', 'sold', 'rented'))");
        DB::statement("ALTER TABLE property_verifications ADD CONSTRAINT property_verifications_method_chk CHECK (verification_method IN ('owner_call', 'whatsapp', 'site_visit', 'document_check'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('property_verifications');
    }
};
