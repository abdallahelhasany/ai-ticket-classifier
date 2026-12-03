<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('subject', 160);
            $table->text('body');
            $table->string('requester', 160)->nullable();
            $table->string('source', 12)->default('manual');
            $table->string('status', 16)->default('routed');

            // Current (final) values. They equal the prediction until a human corrects them.
            $table->string('category', 32);
            $table->string('priority', 16);
            $table->string('team', 32);
            // Set only when the ticket was routed confidently or a human reviewed it.
            $table->string('routed_team', 32)->nullable();

            // What the classifier decided, kept untouched for accuracy measurement.
            $table->string('predicted_category', 32);
            $table->string('predicted_priority', 16);
            $table->string('predicted_team', 32);
            $table->decimal('category_confidence', 5, 4);
            $table->decimal('priority_confidence', 5, 4);
            $table->decimal('team_confidence', 5, 4);

            $table->string('classifier', 24);
            $table->json('explanation');

            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('category');
            $table->index('reviewed_at');
        });

        Schema::create('corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('dimension', 16);
            $table->string('from_label', 32);
            $table->string('to_label', 32);
            $table->json('terms');
            $table->unsignedSmallInteger('weight');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['ticket_id', 'dimension']);
            $table->index(['dimension', 'to_label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('corrections');
        Schema::dropIfExists('tickets');
    }
};
