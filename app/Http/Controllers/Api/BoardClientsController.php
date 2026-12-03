<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\Task;
use Illuminate\Http\Request;

class BoardClientsController extends Controller
{
    /**
     * Возвращает каталог всех клиентских карточек доски.
     * Не зависит от того, какие задачи Kanban загружены в браузере.
     *
     * GET /api/boards/{uuid}/clients?page=1&per_page=200
     */
    public function index(Request $request, string $uuid)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();

        $perPage = min(max((int) $request->query('per_page', 200), 1), 500);

        $clients = Task::query()
            ->where('board_id', $board->id)
            ->whereHas('client')
            ->with(['client', 'column', 'tags'])
            ->withCount('comments')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $items = $clients->getCollection()->map(function (Task $task) {
            $item = $task->toArray();
            $item['column_title'] = $task->column?->title;
            return $item;
        });

        return response()->json([
            'success' => true,
            'clients' => $items->values(),
            'pagination' => [
                'current_page' => $clients->currentPage(),
                'last_page' => $clients->lastPage(),
                'per_page' => $clients->perPage(),
                'total' => $clients->total(),
            ],
        ]);
    }
}
