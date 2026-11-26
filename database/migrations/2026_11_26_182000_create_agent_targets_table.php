<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_targets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('period_month');
            $table->unsignedInteger('target_viewings')->default(0);
            $table->unsignedInteger('target_deals')->default(0);
            $table->decimal('target_sales_volume', 14, 2)->default('0.00');
            $table->foreignId('set_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'period_month'], 'agent_targets_user_month_unique');
        });

        DB::statement('ALTER TABLE agent_targets ADD CONSTRAINT agent_targets_viewings_non_negative CHECK (target_viewings >= 0)');
        DB::statement('ALTER TABLE agent_targets ADD CONSTRAINT agent_targets_deals_non_negative CHECK (target_deals >= 0)');
        DB::statement('ALTER TABLE agent_targets ADD CONSTRAINT agent_targets_volume_non_negative CHECK (target_sales_volume >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_targets');
    }
};
