<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_agreements', function (Blueprint $table): void {
            $table->id();
            $table->string('party_type', 32);
            $table->unsignedBigInteger('party_id');
            $table->unsignedInteger('version_number')->default(1);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('offer_type', 16);
            $table->string('calculation_type', 24);
            $table->decimal('rate_or_amount', 10, 4);
            $table->decimal('agent_split_percent', 5, 2)->nullable();
            $table->text('terms_notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();

            $table->index(['party_type', 'party_id'], 'commission_agreements_party_idx');
            $table->unique(['party_type', 'party_id', 'offer_type', 'version_number'], 'commission_agreements_party_version_unique');
        });

        DB::statement("ALTER TABLE commission_agreements ADD CONSTRAINT commission_agreements_party_type_chk CHECK (party_type IN ('owner', 'external_broker', 'staff_agent'))");
        DB::statement("ALTER TABLE commission_agreements ADD CONSTRAINT commission_agreements_offer_type_chk CHECK (offer_type IN ('sale', 'rent', 'all'))");
        DB::statement("ALTER TABLE commission_agreements ADD CONSTRAINT commission_agreements_calc_type_chk CHECK (calculation_type IN ('percentage', 'fixed', 'rent_months'))");
        DB::statement('ALTER TABLE commission_agreements ADD CONSTRAINT commission_agreements_rate_chk CHECK (rate_or_amount >= 0)');
        DB::statement('ALTER TABLE commission_agreements ADD CONSTRAINT commission_agreements_split_chk CHECK (agent_split_percent IS NULL OR (agent_split_percent >= 0 AND agent_split_percent <= 100))');
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_agreements');
    }
};
