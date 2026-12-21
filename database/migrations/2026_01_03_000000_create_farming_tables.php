<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->decimal('area_ha', 12, 4);
            $t->decimal('latitude', 11, 7);
            $t->decimal('longitude', 11, 7);
            $t->json('boundary')->nullable();
            $t->string('status');
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->text('review_note')->nullable();
            $t->index(['user_id', 'status']);
            $t->timestamps();
        });
        Schema::create('farm_plots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('farm_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->decimal('area_ha', 12, 4);
            $t->json('boundary')->nullable();
            $t->unique(['farm_id', 'name']);
            $t->timestamps();
        });
        Schema::create('crop_seasons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('farm_plot_id')->constrained()->restrictOnDelete();
            $t->string('variety');
            $t->date('planted_on');
            $t->date('ended_on')->nullable();
            $t->string('status');
            $t->index(['farm_plot_id', 'status']);
            $t->timestamps();
        });
        Schema::create('farm_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('crop_season_id')->constrained()->restrictOnDelete();
            $t->string('type');
            $t->string('growth_stage');
            $t->dateTime('performed_at', 3);
            $t->text('notes')->nullable();
            $t->string('import_key', 64)->nullable();
            $t->index(['crop_season_id', 'performed_at']);
            $t->unique(['crop_season_id', 'import_key']);
            $t->timestamps();
        });
        Schema::create('input_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('farm_activity_id')->constrained()->cascadeOnDelete();
            $t->string('category');
            $t->string('name');
            $t->decimal('quantity', 12, 4);
            $t->string('unit');
            $t->timestamps();
        });
        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('crop_season_id')->constrained()->restrictOnDelete();
            $t->string('category');
            $t->unsignedBigInteger('amount_centavos');
            $t->date('spent_on');
            $t->text('description')->nullable();
            $t->index(['crop_season_id', 'spent_on']);
            $t->timestamps();
        });
        Schema::create('harvests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('crop_season_id')->constrained()->restrictOnDelete();
            $t->date('harvested_on');
            $t->decimal('quantity_kg', 12, 4);
            $t->unsignedBigInteger('price_per_kg_centavos');
            $t->index(['crop_season_id', 'harvested_on']);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('harvests');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('input_records');
        Schema::dropIfExists('farm_activities');
        Schema::dropIfExists('crop_seasons');
        Schema::dropIfExists('farm_plots');
        Schema::dropIfExists('farms');
    }
};
