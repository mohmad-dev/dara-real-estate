<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installment_plans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('listing_id')->index();
            $table->string('listing_offer_type', 16)->default('sale');
            $table->string('plan_name_ar', 120);
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);
            $table->decimal('total_price', 14, 2);
            $table->decimal('down_payment', 14, 2);
            $table->decimal('remaining_balance', 14, 2);
            $table->smallInteger('installments_count');
            $table->decimal('installment_amount', 14, 2);
            $table->string('frequency', 24);
            $table->jsonb('extra_payments')->default('[]');
            $table->date('delivery_date')->nullable();
            $table->decimal('extra_fees', 14, 2)->default(0);
            $table->text('extra_fees_notes')->nullable();
            $table->string('developer_or_seller', 255);
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE installment_plans ADD CONSTRAINT installment_plans_sale_listing_fk FOREIGN KEY (listing_id, listing_offer_type) REFERENCES listings (id, offer_type) ON DELETE CASCADE');
        DB::statement("ALTER TABLE installment_plans ADD CONSTRAINT installment_plans_offer_type_sale_chk CHECK (listing_offer_type = 'sale')");
        DB::statement("ALTER TABLE installment_plans ADD CONSTRAINT installment_plans_frequency_chk CHECK (frequency IN ('monthly', 'quarterly', 'semi_annual', 'annual'))");
        DB::statement('ALTER TABLE installment_plans ADD CONSTRAINT installment_plans_amounts_chk CHECK (total_price > 0 AND down_payment >= 0 AND down_payment <= total_price AND remaining_balance = total_price - down_payment AND installments_count > 0 AND installment_amount >= 0 AND extra_fees >= 0)');
        DB::statement('CREATE UNIQUE INDEX installment_plans_one_primary_per_listing ON installment_plans (listing_id) WHERE is_primary = true AND is_active = true');
    }

    public function down(): void
    {
        Schema::dropIfExists('installment_plans');
    }
};
