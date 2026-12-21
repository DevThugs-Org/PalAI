<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('associations', function (Blueprint $t) {
            $t->id();
            foreach (['name', 'municipality', 'province'] as $name) {
                $t->string($name, 150);
            }$t->string('contact')->nullable();
            $t->unique(['name', 'municipality', 'province']);
            $t->timestamps();
        });
        Schema::create('association_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('association_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('position')->default('member');
            $t->string('status')->default('pending');
            $t->timestamp('joined_at')->nullable();
            $t->timestamps();
            $t->unique(['association_id', 'user_id']);
            $t->index(['user_id', 'status']);
        });
        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('association_id')->constrained();
            $t->string('plan');
            $t->unsignedBigInteger('price_centavos');
            $t->date('starts_on');
            $t->date('ends_on');
            $t->string('payment_reference')->unique();
            $t->foreignId('confirmed_by')->nullable()->constrained('users');
            $t->string('status')->default('pending');
            $t->timestamps();
            $t->index(['association_id', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['subscriptions', 'association_members', 'associations'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
