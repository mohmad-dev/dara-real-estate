<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->restrictOnDelete();
            $table->foreignId('deal_id')->nullable()->constrained('deals')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('deposit_amount', 14, 2)->default(0);
            $table->string('status', 24)->default('active')->index();
            $table->text('reason');
            $table->timestampTz('expires_at')->index();
            $table->timestampTz('released_at')->nullable();
            $table->text('release_reason')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();

            $table->index('property_id');
            $table->index('deal_id');
            $table->index('customer_id');
            $table->index('created_by_user_id');
        });

        DB::statement("ALTER TABLE reservations ADD CONSTRAINT reservations_status_chk CHECK (status IN ('active', 'converted', 'expired', 'cancelled'))");
        DB::statement('ALTER TABLE reservations ADD CONSTRAINT reservations_dates_chk CHECK (expires_at > created_at)');
        DB::statement('ALTER TABLE reservations ADD CONSTRAINT reservations_deposit_chk CHECK (deposit_amount >= 0)');
        DB::statement("CREATE UNIQUE INDEX reservations_one_active_per_property ON reservations (property_id) WHERE status = 'active'");

        Schema::create('reservation_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('reason');
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('metadata')->default('{}');
            $table->timestampTz('created_at')->useCurrent();

            $table->index('reservation_id');
            $table->index('changed_by_user_id');
        });

        DB::statement("ALTER TABLE reservation_histories ADD CONSTRAINT reservation_histories_to_status_chk CHECK (to_status IN ('active', 'converted', 'expired', 'cancelled'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_histories');
        Schema::dropIfExists('reservations');
    }
};
