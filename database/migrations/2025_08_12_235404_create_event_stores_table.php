<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('event_stores', function (Blueprint $table) {
            $table->id();
            $table->string('aggregate_type'); // e.g., 'task', 'user'
            $table->string('aggregate_id'); // e.g., task ID, user ID
            $table->string('event_type'); // e.g., 'task.created', 'task.updated'
            $table->json('event_data'); // The actual event data
            $table->json('metadata')->nullable(); // Additional metadata
            $table->integer('version'); // Event version for optimistic locking
            $table->timestamp('occurred_at');
            $table->timestamps();

            // Indexes for performance
            $table->index(['aggregate_type', 'aggregate_id']);
            $table->index(['event_type']);
            $table->index(['occurred_at']);
            $table->unique(['aggregate_type', 'aggregate_id', 'version']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_stores');
    }
};
