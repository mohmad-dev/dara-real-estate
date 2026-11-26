<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_brokers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 200);
            $table->string('company_name', 200)->nullable();
            $table->text('phone_encrypted');
            $table->char('phone_hash', 64);
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        DB::statement('CREATE UNIQUE INDEX external_brokers_phone_hash_unique ON external_brokers (phone_hash) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('external_brokers');
    }
};
