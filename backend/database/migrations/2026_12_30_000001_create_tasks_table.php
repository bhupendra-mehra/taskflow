<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the tasks table.
 *
 * Each task belongs to one user. The status column is limited to three values,
 * and an index on (user_id, status) keeps per-user status filters fast.
 */
return new class extends Migration
{
    /**
     * Run the migration: create the tasks table.
     */
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('status', ['pending', 'in_progress', 'completed'])->default('pending');
            $table->date('due_date')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migration: drop the tasks table.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};

