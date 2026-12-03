<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('clients', 'task_id') || !Schema::hasColumn('tasks', 'client_id')) {
            return;
        }

        // Переносим старые связи: clients.task_id -> tasks.client_id.
        // Старый столбец clients.task_id намеренно НЕ удаляется в этой миграции.
        DB::table('clients')
            ->whereNotNull('task_id')
            ->orderBy('id')
            ->chunkById(500, function ($clients) {
                foreach ($clients as $client) {
                    DB::table('tasks')
                        ->where('id', $client->task_id)
                        ->whereNull('client_id')
                        ->update(['client_id' => $client->id]);
                }
            });
    }

    public function down(): void
    {
        // Автоматический откат не выполняется: client_id мог быть заполнен
        // новыми задачами после миграции. Ручной откат безопаснее.
    }
};
