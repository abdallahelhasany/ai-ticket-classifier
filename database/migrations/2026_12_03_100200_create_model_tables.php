<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('label_stats', function (Blueprint $table) {
            $table->id();
            $table->string('dimension', 16);
            $table->string('label', 32);
            $table->unsignedInteger('docs')->default(0);
            $table->unsignedInteger('tokens')->default(0);
            $table->timestamps();
            $table->unique(['dimension', 'label']);
        });

        Schema::create('term_weights', function (Blueprint $table) {
            $table->id();
            $table->string('dimension', 16);
            $table->string('label', 32);
            $table->string('term', 64);
            $table->unsignedInteger('seed_count')->default(0);
            $table->unsignedInteger('learned_count')->default(0);
            $table->timestamps();
            $table->unique(['dimension', 'label', 'term']);
            $table->index(['dimension', 'term']);
        });

        Schema::create('classification_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('match_type', 12)->default('keyword');
            $table->string('pattern', 120);
            $table->string('category', 32)->nullable();
            $table->string('priority', 16)->nullable();
            $table->string('team', 32)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamps();
            $table->index(['active', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classification_rules');
        Schema::dropIfExists('term_weights');
        Schema::dropIfExists('label_stats');
    }
};
