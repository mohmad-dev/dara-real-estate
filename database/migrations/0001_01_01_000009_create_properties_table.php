<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('slug', 200);
            $table->string('source_type', 24);

            $table->foreignId('owner_id')->nullable()->constrained('owners')->nullOnDelete();
            $table->foreignId('external_broker_id')->nullable()->constrained('external_brokers')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();

            $table->string('category', 32)->index();
            $table->decimal('area_sqm', 10, 2);
            $table->smallInteger('rooms_count')->nullable();
            $table->smallInteger('bathrooms_count')->nullable();
            $table->smallInteger('floor_number')->nullable();
            $table->smallInteger('total_floors')->nullable();
            $table->string('finishing_status', 32);

            $table->text('address_details_ar')->nullable();
            $table->text('address_normalized')->nullable();
            $table->string('title_ar', 255);
            $table->text('description_ar')->nullable();
            $table->jsonb('features')->default('{}');
            $table->text('search_text_normalized')->default('');

            $table->string('listing_agreement_ref', 120)->nullable();
            $table->string('review_status', 24)->default('pending')->index();
            $table->text('rejection_reason')->nullable();
            $table->string('availability_status', 32)->default('available')->index();

            $table->boolean('owner_authorizes_sale_while_rented')->default(false);
            $table->date('lease_end_date')->nullable();
            $table->decimal('current_monthly_rent', 14, 2)->nullable();
            $table->boolean('tenant_vacates_on_sale')->nullable();
            $table->text('lease_terms_summary')->nullable();

            $table->timestampTz('last_verified_at')->nullable();
            $table->timestampTz('verification_due_at')->nullable();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('verification_notified_at')->nullable();

            $table->text('internal_notes')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('owner_id');
            $table->index('external_broker_id');
            $table->index('project_id');
            $table->index('submitted_by_user_id');
            $table->index('assigned_agent_id');
            $table->index('location_id');
            $table->index('verified_by_user_id');
        });

        DB::statement("ALTER TABLE properties ADD CONSTRAINT properties_source_type_chk CHECK (source_type IN ('direct_owner', 'staff_agent', 'external_broker', 'developer'))");
        DB::statement("ALTER TABLE properties ADD CONSTRAINT properties_category_chk CHECK (category IN ('apartment', 'villa', 'house', 'land', 'shop', 'office', 'commercial_unit'))");
        DB::statement("ALTER TABLE properties ADD CONSTRAINT properties_finishing_chk CHECK (finishing_status IN ('core_shell', 'semi_finished', 'finished', 'super_lux', 'furnished'))");
        DB::statement("ALTER TABLE properties ADD CONSTRAINT properties_review_status_chk CHECK (review_status IN ('pending', 'approved', 'rejected'))");
        DB::statement("ALTER TABLE properties ADD CONSTRAINT properties_availability_status_chk CHECK (availability_status IN ('available', 'reserved', 'pending_verification', 'sold', 'rented'))");
        DB::statement('ALTER TABLE properties ADD CONSTRAINT properties_area_positive_chk CHECK (area_sqm > 0)');
        DB::statement('ALTER TABLE properties ADD CONSTRAINT properties_rent_non_negative_chk CHECK (current_monthly_rent IS NULL OR current_monthly_rent >= 0)');

        DB::statement('CREATE INDEX properties_search_trgm_idx ON properties USING gin (search_text_normalized gin_trgm_ops)');
        DB::statement('CREATE INDEX properties_address_trgm_idx ON properties USING gin (address_normalized gin_trgm_ops)');
        DB::statement("CREATE INDEX properties_verification_due_idx ON properties (verification_due_at) WHERE availability_status IN ('available', 'pending_verification') AND deleted_at IS NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
