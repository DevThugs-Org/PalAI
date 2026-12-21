<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disease_assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('crop_season_id')->constrained();
            $t->foreignId('requested_by')->constrained('users');
            $t->string('image_path');
            $t->string('status')->default('queued')->index();
            $t->string('label')->nullable();
            $t->double('confidence')->nullable();
            $t->string('model_version')->nullable();
            $t->string('failure_reason')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->index(['crop_season_id', 'created_at']);
        });
        Schema::create('advisories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('disease_assessment_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('template_key');
            $t->unsignedInteger('template_version');
            $t->string('severity');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisories');
        Schema::dropIfExists('disease_assessments');
    }
};
