<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('deal_id')->nullable()->constrained('deals')->nullOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->string('entry_type', 40);
            $table->string('direction', 16);
            $table->string('party_type', 32)->nullable();
            $table->unsignedBigInteger('party_id')->nullable();
            $table->text('description');
            $table->decimal('total_amount', 14, 2);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->decimal('outstanding_amount', 14, 2);
            $table->string('status', 24)->default('pending')->index();
            $table->date('due_date')->nullable();
            $table->timestampsTz();

            $table->index('deal_id');
            $table->index('property_id');
            $table->index(['party_type', 'party_id'], 'ledger_entries_party_idx');
        });

        DB::statement("ALTER TABLE ledger_entries ADD CONSTRAINT ledger_entries_type_chk CHECK (entry_type IN ('commission_receivable', 'agent_commission_payable', 'broker_commission_payable', 'promotion_fee', 'photography_fee', 'marketing_expense', 'operating_expense'))");
        DB::statement("ALTER TABLE ledger_entries ADD CONSTRAINT ledger_entries_direction_chk CHECK (direction IN ('inflow', 'outflow'))");
        DB::statement("ALTER TABLE ledger_entries ADD CONSTRAINT ledger_entries_party_type_chk CHECK (party_type IS NULL OR party_type IN ('customer', 'owner', 'user', 'external_broker', 'vendor'))");
        DB::statement("ALTER TABLE ledger_entries ADD CONSTRAINT ledger_entries_status_chk CHECK (status IN ('pending', 'partially_paid', 'paid', 'void'))");
        DB::statement('ALTER TABLE ledger_entries ADD CONSTRAINT ledger_entries_amounts_chk CHECK (total_amount >= 0 AND paid_amount >= 0 AND paid_amount <= total_amount AND outstanding_amount = total_amount - paid_amount)');

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ledger_entry_id')->constrained('ledger_entries')->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 24);
            $table->string('reference_number', 100)->nullable();
            $table->timestampTz('paid_at');
            $table->foreignId('recorded_by_user_id')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->index('ledger_entry_id');
            $table->index('recorded_by_user_id');
        });

        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_amount_chk CHECK (amount > 0)');
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_method_chk CHECK (payment_method IN ('cash', 'bank_transfer', 'instapay', 'vodafone_cash', 'cheque'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('ledger_entries');
    }
};
