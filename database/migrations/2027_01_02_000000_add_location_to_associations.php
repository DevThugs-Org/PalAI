<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('associations', function (Blueprint $t) {
            $t->string('address')->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            // False while the pin only marks the barangay or city.
            $t->boolean('location_confirmed')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('associations', fn (Blueprint $t) => $t->dropColumn(['address', 'latitude', 'longitude', 'location_confirmed']));
    }
};
