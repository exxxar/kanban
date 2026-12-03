<?php

namespace App\Http\Middleware;

use App\Models\Board;
use App\Models\Client;
use App\Models\Column;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TaskComment;
use App\Services\BoardAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBoardAccess
{
    public function __construct(private BoardAccess $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        $board = $this->resolveBoard($request);

        // Маршруты без привязки к конкретной доске не ограничиваем.
        if (!$board || !$this->access->isClosed($board)) {
            return $next($request);
        }

        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson()) {
                abort(401, 'Для доступа к закрытой доске необходимо войти в систему');
            }

            return redirect()->guest(
                route('board.login', ['uuid' => $board->uuid])
            );
        }

        $path = '/' . ltrim($request->path(), '/');
        $method = strtoupper($request->method());

        $permission = match ($method) {
            'GET', 'HEAD' => 'view',
            'POST' => 'create',
            'PUT', 'PATCH' => 'update',
            'DELETE' => 'delete',
            default => 'view',
        };

        // Управление доступом/участниками/ролями — только для администратора доски.
        if (
            str_contains($path, '/access')
            || str_contains($path, '/members')
            || str_contains($path, '/roles')
        ) {
            $permission = 'manage_members';
        }

        if (
            str_ends_with($path, '/config')
            || str_ends_with($path, '/refresh-uuid')
        ) {
            $permission = 'manage_settings';
        }

        $this->access->requirePermission($board, $user, $permission);

        $request->attributes->set('board', $board);
        $request->attributes->set(
            'board_permissions',
            $this->access->permissions($board, $user)
        );

        return $next($request);
    }

    private function resolveBoard(Request $request): ?Board
    {
        foreach (['uuid', 'board_uuid'] as $key) {
            $uuid = $request->route($key) ?? $request->input($key);

            if (is_string($uuid) && $uuid !== '') {
                $board = Board::where('uuid', $uuid)->first();
                if ($board) {
                    return $board;
                }
            }
        }

        $boardParam = $request->route('board');

        if ($boardParam instanceof Board) {
            return $boardParam;
        }

        if (is_numeric($boardParam)) {
            $board = Board::find($boardParam);
            if ($board) {
                return $board;
            }
        }

        foreach (['task', 'taskId', 'cardId'] as $key) {
            $value = $request->route($key);
            $task = $value instanceof Task
                ? $value
                : (is_numeric($value) ? Task::find($value) : null);

            if ($task) {
                return $task->board;
            }
        }

        $value = $request->route('column');
        $column = $value instanceof Column
            ? $value
            : (is_numeric($value) ? Column::find($value) : null);

        if ($column) {
            return $column->board;
        }

        $value = $request->route('comment');
        $comment = $value instanceof TaskComment
            ? $value
            : (is_numeric($value) ? TaskComment::find($value) : null);

        if ($comment?->task) {
            return $comment->task->board;
        }

        $value = $request->route('tag');
        $tag = $value instanceof Tag
            ? $value
            : (is_numeric($value) ? Tag::find($value) : null);

        if ($tag) {
            return $tag->board;
        }

        $value = $request->route('client');
        $client = $value instanceof Client
            ? $value
            : (is_numeric($value) ? Client::with('task')->find($value) : null);

        if ($client?->task) {
            return $client->task->board;
        }

        return null;
    }
}
