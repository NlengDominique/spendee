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
        Schema::table('tasks', function (Blueprint $table) {
            // Composite index for user_id + status (most common query pattern)
            $table->index(['user_id', 'status'], 'idx_tasks_user_status');
            
            // Composite index for user_id + priority
            $table->index(['user_id', 'priority'], 'idx_tasks_user_priority');
            
            // Composite index for user_id + due_date (for date range queries)
            $table->index(['user_id', 'due_date'], 'idx_tasks_user_due_date');
            
            // Index for due_date alone (for overdue tasks queries)
            $table->index('due_date', 'idx_tasks_due_date');
            
            // Composite index for user_id + status + completed_at (for completed tasks)
            $table->index(['user_id', 'status', 'completed_at'], 'idx_tasks_user_status_completed');
            
            // Index for created_at (for sorting)
            $table->index('created_at', 'idx_tasks_created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex('idx_tasks_user_status');
            $table->dropIndex('idx_tasks_user_priority');
            $table->dropIndex('idx_tasks_user_due_date');
            $table->dropIndex('idx_tasks_due_date');
            $table->dropIndex('idx_tasks_user_status_completed');
            $table->dropIndex('idx_tasks_created_at');
        });
    }
};
