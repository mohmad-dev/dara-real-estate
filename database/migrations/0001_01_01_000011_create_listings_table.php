<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('offer_type', 16);
            $table->decimal('asking_price', 14, 2);
            $table->char('currency', 3)->default('EGP');
            $table->boolean('accepts_cash')->default(true);
            $table->decimal('cash_price', 14, 2)->nullable();
            $table->boolean('accepts_installments')->default(false);
            $table->string('rent_period', 16)->nullable();
            $table->boolean('is_negotiable')->default(false);
            $table->boolean('discloses_active_tenancy')->default(false);
            $table->text('tenancy_disclosure_summary')->nullable();
            $table->string('review_status', 24)->default('pending');
            $table->string('publication_status', 24)->default('draft');
            $table->timestampTz('published_at')->nullable();
            $table->text('hidden_reason')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->text('closed_reason')->nullable();
            $table->timestampTz('archived_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('property_id');
            $table->unique(['id', 'offer_type'], 'listings_id_offer_type_unique');
        });

        DB::statement("ALTER TABLE listings ADD CONSTRAINT listings_offer_type_chk CHECK (offer_type IN ('sale', 'rent'))");
        DB::statement('ALTER TABLE listings ADD CONSTRAINT listings_asking_price_chk CHECK (asking_price > 0)');
        DB::statement('ALTER TABLE listings ADD CONSTRAINT listings_cash_price_chk CHECK (cash_price IS NULL OR cash_price > 0)');
        DB::statement("ALTER TABLE listings ADD CONSTRAINT listings_review_status_chk CHECK (review_status IN ('pending', 'approved', 'rejected'))");
        DB::statement("ALTER TABLE listings ADD CONSTRAINT listings_publication_status_chk CHECK (publication_status IN ('draft', 'published', 'hidden', 'closed', 'archived', 'removed'))");
        DB::statement("ALTER TABLE listings ADD CONSTRAINT listings_sale_payment_mode_chk CHECK (offer_type <> 'sale' OR (accepts_cash = true OR accepts_installments = true))");
        DB::statement("ALTER TABLE listings ADD CONSTRAINT listings_rent_mode_chk CHECK (offer_type <> 'rent' OR (accepts_installments = false AND rent_period IN ('monthly', 'yearly')))");
        DB::statement('ALTER TABLE listings ADD CONSTRAINT listings_tenancy_disclosure_chk CHECK (discloses_active_tenancy = false OR tenancy_disclosure_summary IS NOT NULL)');

        DB::statement("CREATE UNIQUE INDEX listings_one_published_per_property_offer_type ON listings (property_id, offer_type) WHERE publication_status = 'published' AND deleted_at IS NULL");
        DB::statement('CREATE INDEX listings_catalog_filter_idx ON listings (publication_status, review_status, offer_type, asking_price) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
