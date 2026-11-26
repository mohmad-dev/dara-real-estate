<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('listing_id')->nullable()->constrained('listings')->nullOnDelete();
            $table->string('inquiry_type', 32);
            $table->date('preferred_date')->nullable();
            $table->text('message')->nullable();
            $table->foreignId('assigned_agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 32)->default('new')->index();
            $table->text('closed_reason')->nullable();
            $table->timestampsTz();

            $table->index('customer_id');
            $table->index('property_id');
            $table->index('listing_id');
            $table->index('assigned_agent_id');
        });

        DB::statement("ALTER TABLE inquiries ADD CONSTRAINT inquiries_type_chk CHECK (inquiry_type IN ('viewing_request', 'callback_request', 'general'))");
        DB::statement("ALTER TABLE inquiries ADD CONSTRAINT inquiries_status_chk CHECK (status IN ('new', 'assigned', 'contacted', 'converted_to_viewing', 'closed'))");

        Schema::create('consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->cascadeOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('owners')->cascadeOnDelete();
            $table->char('phone_hash', 64)->index();
            $table->string('purpose', 32);
            $table->boolean('granted');
            $table->string('privacy_notice_version', 32);
            $table->char('source_ip_hash', 64)->nullable();
            $table->timestampTz('captured_at');
            $table->timestampTz('created_at')->useCurrent();

            $table->index('customer_id');
            $table->index('owner_id');
        });

        DB::statement("ALTER TABLE consents ADD CONSTRAINT consents_purpose_chk CHECK (purpose IN ('contact_request', 'marketing', 'owner_submission'))");

        Schema::create('customer_interactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('channel', 24);
            $table->text('summary');
            $table->timestampTz('next_follow_up_at')->nullable();
            $table->timestampTz('follow_up_completed_at')->nullable();
            $table->timestampsTz();

            $table->index('customer_id');
            $table->index('user_id');
        });

        DB::statement("ALTER TABLE customer_interactions ADD CONSTRAINT customer_interactions_channel_chk CHECK (channel IN ('call', 'whatsapp', 'viewing', 'meeting'))");
        DB::statement('CREATE INDEX customer_interactions_open_followup_idx ON customer_interactions (next_follow_up_at) WHERE follow_up_completed_at IS NULL AND next_follow_up_at IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_interactions');
        Schema::dropIfExists('consents');
        Schema::dropIfExists('inquiries');
    }
};
