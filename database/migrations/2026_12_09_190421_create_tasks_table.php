<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('project_id')
                ->constrained('projects')
                ->restrictOnDelete();

            $table->foreignId('assigned_to')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('title', 255);

            $table->text('description');

            $table->enum('status', [
                'PENDING',
                'IN_PROGRESS',
                'DONE',
                'OVERDUE',
                'CLOSED',
            ])->default('PENDING');

            $table->enum('priority', [
                'LOW',
                'MEDIUM',
                'HIGH',
            ])->default('MEDIUM');

            $table->dateTime('due_date');

            $table->timestamps();

            $table->index(['status', 'due_date']);

            $table->index(['assigned_to', 'status']);

            $table->index(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};