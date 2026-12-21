<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('info_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained('users');
            $table->string('title');
            $table->string('category', 80);
            $table->string('locale', 8);
            $table->text('body');
            $table->string('file_path')->nullable();
            $table->string('status', 32)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->index(['status', 'locale', 'category']);
            $table->timestamps();
        });
        Schema::create('assistance_programs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description');
            $table->text('eligibility');
            $table->date('opens_on');
            $table->date('closes_on');
            $table->index(['opens_on', 'closes_on']);
            $table->timestamps();
        });
        Schema::create('assistance_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assistance_program_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->json('details');
            $table->timestamp('submitted_at')->nullable();
            $table->unique(['assistance_program_id', 'user_id'], 'program_applicant_unique');
            $this->reviewFields($table);
        });
        Schema::create('income_loss_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('crop_season_id')->constrained();
            $table->string('cause');
            $table->date('occurred_on');
            $table->unsignedBigInteger('claimed_centavos');
            $table->unsignedBigInteger('verified_centavos')->nullable();
            $table->string('evidence_path');
            $table->index(['user_id', 'status']);
            $this->reviewFields($table);
        });
    }

    private function reviewFields(Blueprint $table): void
    {
        $table->string('status', 32)->default('draft')->index();
        $table->foreignId('reviewed_by')->nullable()->constrained('users');
        $table->text('review_note')->nullable();
        $table->timestamps();
    }

    public function down(): void
    {
        foreach (['income_loss_reports', 'assistance_applications', 'assistance_programs', 'info_materials'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
