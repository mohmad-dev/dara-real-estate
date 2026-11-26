<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owner_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('tracking_code', 32)->unique();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('listing_id')->nullable()->constrained('listings')->nullOnDelete();
            $table->string('request_type', 32);
            $table->jsonb('payload')->default('{}');
            $table->string('status', 24)->default('pending')->index();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestampsTz();

            $table->index('owner_id');
            $table->index('property_id');
            $table->index('listing_id');
            $table->index('reviewed_by_user_id');
        });

        DB::statement("ALTER TABLE owner_requests ADD CONSTRAINT owner_requests_type_chk CHECK (request_type IN ('new_submission', 'price_change', 'report_sold', 'report_rented', 'update_details', 'remove_listing'))");
        DB::statement("ALTER TABLE owner_requests ADD CONSTRAINT owner_requests_status_chk CHECK (status IN ('pending', 'approved', 'rejected'))");

        Schema::create('owner_communications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('channel', 24);
            $table->text('summary');
            $table->timestampTz('communicated_at');
            $table->timestampsTz();

            $table->index('owner_id');
            $table->index('property_id');
            $table->index('user_id');
        });

        DB::statement("ALTER TABLE owner_communications ADD CONSTRAINT owner_communications_channel_chk CHECK (channel IN ('call', 'whatsapp', 'meeting', 'email'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_communications');
        Schema::dropIfExists('owner_requests');
    }
};
