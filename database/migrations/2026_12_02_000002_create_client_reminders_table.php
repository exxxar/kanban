<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('client_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->text('goal');
            $table->dateTime('due_at')->index();
            $table->json('recipients');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('viewed_at')->nullable();
            $table->dateTime('completed_at')->nullable()->index();
            $table->dateTime('email_sent_at')->nullable()->index();
            $table->timestamps();
            $table->index(['board_id', 'completed_at', 'due_at']);
        });
    }

    public function down(): void { Schema::dropIfExists('client_reminders'); }
};
