<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deals', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->foreignId('property_id')->constrained('properties')->restrictOnDelete();
            $table->foreignId('listing_id')->constrained('listings')->restrictOnDelete();
            $table->foreignId('installment_plan_id')->nullable()->constrained('installment_plans')->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('owners')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('assigned_agent_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('external_broker_id')->nullable()->constrained('external_brokers')->nullOnDelete();
            $table->string('payment_mode', 24);
            $table->string('pipeline_status', 24)->default('new')->index();
            $table->decimal('agreed_price', 14, 2)->nullable();
            $table->text('lost_reason')->nullable();
            $table->foreignId('commission_agreement_id')->nullable()->constrained('commission_agreements')->nullOnDelete();
            $table->jsonb('commission_snapshot')->default('{}');
            $table->timestampTz('agreed_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampTz('lost_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('property_id');
            $table->index('listing_id');
            $table->index('installment_plan_id');
            $table->index('owner_id');
            $table->index('customer_id');
            $table->index('assigned_agent_id');
            $table->index('external_broker_id');
            $table->index('commission_agreement_id');
        });

        DB::statement("ALTER TABLE deals ADD CONSTRAINT deals_payment_mode_chk CHECK (payment_mode IN ('cash', 'installment', 'rent'))");
        DB::statement("ALTER TABLE deals ADD CONSTRAINT deals_pipeline_status_chk CHECK (pipeline_status IN ('new', 'negotiating', 'agreed', 'completed', 'lost'))");
        DB::statement('ALTER TABLE deals ADD CONSTRAINT deals_agreed_price_chk CHECK (agreed_price IS NULL OR agreed_price > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('deals');
    }
};
