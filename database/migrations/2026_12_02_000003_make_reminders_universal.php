<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Сохраняем существующие напоминания, меняя только название таблицы.
        if (Schema::hasTable('client_reminders') && !Schema::hasTable('board_reminders')) {
            Schema::rename('client_reminders', 'board_reminders');
        }

        if (!Schema::hasTable('board_reminders') || !Schema::hasColumn('board_reminders', 'client_id')) {
            return;
        }

        Schema::table('board_reminders', function (Blueprint $table) {
            // После переименования таблицы имя старого FK сохраняет исходное имя.
            $table->dropForeign('client_reminders_client_id_foreign');
            $table->unsignedBigInteger('client_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Возвращаем прежнее имя таблицы. client_id оставляем nullable,
        // поскольку за время работы могли появиться напоминания по обычным задачам.
        if (Schema::hasTable('board_reminders') && !Schema::hasTable('client_reminders')) {
            Schema::rename('board_reminders', 'client_reminders');
        }
    }
};
