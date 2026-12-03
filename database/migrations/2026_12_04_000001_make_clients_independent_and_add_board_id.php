<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Переводит clients на независимую модель:
     * Client belongs to Board, Client hasMany Tasks,
     * Task belongsTo Client через tasks.client_id.
     *
     * Старое clients.task_id сохраняется как nullable legacy-поле
     * для совместимости со старым кодом/данными, но больше не является
     * источником связи.
     */
    public function up(): void
    {
        // Удаляем старый FK clients.task_id -> tasks.id, если он существует.
        $legacyForeignKey = DB::selectOne(
            <<<'SQL'
                SELECT CONSTRAINT_NAME AS constraint_name
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE CONSTRAINT_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'clients'
                  AND COLUMN_NAME = 'task_id'
                  AND REFERENCED_TABLE_NAME = 'tasks'
                LIMIT 1
            SQL
        );

        if ($legacyForeignKey && !empty($legacyForeignKey->constraint_name)) {
            $constraintName = str_replace('`', '``', $legacyForeignKey->constraint_name);

            DB::statement("ALTER TABLE `clients` DROP FOREIGN KEY `{$constraintName}`");
        }

        // Клиент теперь может существовать без задачи.
        DB::statement(
            'ALTER TABLE `clients` MODIFY COLUMN `task_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL'
        );

        // Добавляем принадлежность клиента доске, если колонка ещё не создана.
        if (!Schema::hasColumn('clients', 'board_id')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->unsignedBigInteger('board_id')->nullable()->after('id');
            });
        }

        // Создаём индекс только если его ещё нет.
        $boardIndexExists = DB::selectOne(
            <<<'SQL'
                SELECT 1 AS `exists`
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'clients'
                  AND INDEX_NAME = 'clients_board_id_index'
                LIMIT 1
            SQL
        );

        if (!$boardIndexExists) {
            Schema::table('clients', function (Blueprint $table) {
                $table->index('board_id', 'clients_board_id_index');
            });
        }

        // Переносим старую связь clients.task_id в tasks.client_id,
        // не перезаписывая уже заполненный client_id.
        DB::statement(
            <<<'SQL'
                UPDATE `tasks` AS t
                INNER JOIN `clients` AS c ON c.`task_id` = t.`id`
                SET t.`client_id` = c.`id`
                WHERE t.`client_id` IS NULL
            SQL
        );

        // Заполняем board_id из актуальной связи tasks.client_id.
        DB::statement(
            <<<'SQL'
                UPDATE `clients` AS c
                INNER JOIN `tasks` AS t ON t.`client_id` = c.`id`
                SET c.`board_id` = t.`board_id`
                WHERE c.`board_id` IS NULL
            SQL
        );

        // Дополнительная совместимость для записей, у которых client_id
        // ещё не был заполнен, но сохранился clients.task_id.
        DB::statement(
            <<<'SQL'
                UPDATE `clients` AS c
                INNER JOIN `tasks` AS t ON t.`id` = c.`task_id`
                SET c.`board_id` = t.`board_id`
                WHERE c.`board_id` IS NULL
            SQL
        );

        // Не завершаем миграцию молча, если часть клиентов не удалось
        // привязать к доске: это нужно исправить до продолжения работы.
        $unassignedCount = DB::table('clients')
            ->whereNull('board_id')
            ->count();

        if ($unassignedCount > 0) {
            throw new RuntimeException(
                "Миграция остановлена: {$unassignedCount} клиент(ов) остались без board_id. "
                . 'Проверьте clients.task_id и tasks.board_id, затем повторите миграцию.'
            );
        }
    }

    /**
     * Автоматический rollback намеренно не реализован.
     *
     * После перехода на Client hasMany Tasks один клиент может быть связан
     * с несколькими задачами, а новый клиент может не иметь задач вообще.
     * Поэтому безопасно восстановить обязательный clients.task_id
     * и прежнюю модель связи автоматически невозможно.
     */
    public function down(): void
    {
        throw new RuntimeException(
            'Откат этой миграции автоматически не поддерживается: '
            . 'переход на Client -> many Tasks теряет обратимую однозначность. '
            . 'Для возврата к старой схеме требуется отдельный план восстановления данных.'
        );
    }
};
