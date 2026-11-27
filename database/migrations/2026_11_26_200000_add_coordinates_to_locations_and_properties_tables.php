<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table): void {
            $table->decimal('latitude', 10, 7)->nullable()->after('slug');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->decimal('map_zoom', 4, 2)->nullable()->after('longitude');
        });

        Schema::table('properties', function (Blueprint $table): void {
            $table->decimal('latitude', 10, 7)->nullable()->after('address_normalized');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');

            $table->index(['latitude', 'longitude'], 'properties_lat_lng_idx');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->dropIndex('properties_lat_lng_idx');
            $table->dropColumn(['latitude', 'longitude']);
        });

        Schema::table('locations', function (Blueprint $table): void {
            $table->dropColumn(['latitude', 'longitude', 'map_zoom']);
        });
    }
};
