<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\Client;
use App\Models\Column;

trait BoardDataTrait
{
    /**
     * Единая загрузка данных доски.
     * Используется в show() и getBoard().
     */
    protected function loadBoardData(Board $board): Board
    {
        $boardId = $board->id;

        // Определяем первую колонку в соответствии с сортировкой DESC.
        $firstColumn = Column::where('board_id', $boardId)
            ->orderBy('position', 'desc')
            ->orderBy('id', 'asc')
            ->first();

        // Переносим клиентов без колонки в первую колонку.
        if ($firstColumn) {
            Client::where('board_id', $boardId)
                ->whereNull('column_id')
                ->update([
                    'column_id' => $firstColumn->id,
                ]);
        }

        // Загружаем все необходимые данные.
        $board->load([
            // Колонки
            'columns' => function ($query) use ($boardId) {
                $query
                    ->where('board_id', $boardId)
                    ->withCount([
                        'tasks' => function ($taskQuery) use ($boardId) {
                            $taskQuery->where('board_id', $boardId);
                        },
                    ])
                    ->orderBy('position', 'asc')
                    ->orderBy('id', 'desc');
            },

            // Клиенты каждой колонки
            'columns.clients' => function ($query) use ($boardId) {
                $query
                    ->where('board_id', $boardId)
                    ->withCount([
                        'tasks' => function ($taskQuery) use ($boardId) {
                            $taskQuery->where('board_id', $boardId);
                        },
                    ])
                    ->orderBy('position', 'asc')
                    ->orderBy('id', 'desc');
            },

            // Задачи каждой колонки
            'columns.tasks' => function ($query) use ($boardId) {
                $query
                    ->where('board_id', $boardId)
                    ->withCount('comments')
                    ->orderBy('position', 'asc')
                    ->orderBy('id', 'desc');
            },
        ]);

        // Ограничиваем количество загруженных задач,
        // сохраняя полный tasks_count.
        $board->columns->each(function ($column) {
            $column->setRelation(
                'tasks',
                $column->tasks->take(5)
            );
        });

        return $board;
    }
}
