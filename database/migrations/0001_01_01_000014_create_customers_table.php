<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 200);
            $table->text('phone_encrypted');
            $table->char('phone_hash', 64);
            $table->string('preferred_contact_channel', 24)->default('phone');
            $table->decimal('budget_min', 14, 2)->nullable();
            $table->decimal('budget_max', 14, 2)->nullable();
            $table->jsonb('preferred_location_ids')->default('[]');
            $table->jsonb('desired_categories')->default('[]');
            $table->text('requirements_notes')->nullable();
            $table->foreignId('assigned_agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 32);
            $table->string('status', 24)->default('new')->index();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('assigned_agent_id');
        });

        DB::statement('CREATE UNIQUE INDEX customers_phone_hash_unique ON customers (phone_hash) WHERE deleted_at IS NULL');
        DB::statement("ALTER TABLE customers ADD CONSTRAINT customers_channel_chk CHECK (preferred_contact_channel IN ('phone', 'whatsapp'))");
        DB::statement("ALTER TABLE customers ADD CONSTRAINT customers_source_chk CHECK (source IN ('website_viewing', 'website_callback', 'whatsapp', 'referral', 'walk_in'))");
        DB::statement("ALTER TABLE customers ADD CONSTRAINT customers_status_chk CHECK (status IN ('new', 'contacted', 'qualified', 'active', 'archived'))");
        DB::statement('ALTER TABLE customers ADD CONSTRAINT customers_budget_chk CHECK ((budget_min IS NULL OR budget_min >= 0) AND (budget_max IS NULL OR budget_max >= 0) AND (budget_min IS NULL OR budget_max IS NULL OR budget_max >= budget_min))');
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
