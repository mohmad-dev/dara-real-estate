<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owners', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 200);
            $table->text('phone_encrypted');
            $table->char('phone_hash', 64);
            $table->text('secondary_phone_encrypted')->nullable();
            $table->string('owner_type', 24)->default('individual');
            $table->text('notes')->nullable();
            $table->foreignId('assigned_agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('assigned_agent_id');
        });

        DB::statement("ALTER TABLE owners ADD CONSTRAINT owners_type_chk CHECK (owner_type IN ('individual', 'company', 'representative'))");
        DB::statement('CREATE UNIQUE INDEX owners_phone_hash_unique ON owners (phone_hash) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('owners');
    }
};
