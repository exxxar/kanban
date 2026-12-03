<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\ClientReminder;
use App\Models\Task;
use Illuminate\Http\Request;

class ClientReminderController extends Controller
{
    /** Получить все напоминания доски или напоминания конкретной карточки. */
    public function index(string $uuid, Request $request)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();

        $query = ClientReminder::query()
            ->with([
                'task:id,title,type,column_id',
                'client:id,task_id,company_name,contact_person,phone',
            ])
            ->where('board_id', $board->id);

        if ($request->filled('task_id')) {
            $query->where('task_id', $request->integer('task_id'));
        }

        $reminders = $query
            ->orderByRaw('CASE WHEN completed_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('due_at')
            ->get();

        return response()->json(['reminders' => $reminders]);
    }

    /** Создать напоминание для любой карточки Kanban, независимо от её типа. */
    public function store(Request $request, string $uuid, int $taskId)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();
        $task = Task::with('client')
            ->where('board_id', $board->id)
            ->findOrFail($taskId);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'goal' => ['required', 'string', 'max:5000'],
            'due_at' => ['required', 'date', 'after:now'],
            'recipients' => ['required', 'array', 'min:1', 'max:10'],
            'recipients.*' => ['required', 'email', 'max:255'],
        ]);

        $recipients = array_values(array_unique(array_map(
            static fn ($email) => mb_strtolower(trim($email)),
            $data['recipients']
        )));

        $reminder = ClientReminder::create([
            'board_id' => $board->id,
            'task_id' => $task->id,
            // Для обычных задач client_id будет NULL. Для клиентских карточек
            // сохраняем связь с клиентом для обратной совместимости и удобного вывода.
            'client_id' => $task->client?->id,
            'title' => $data['title'] ?? null,
            'goal' => $data['goal'],
            'due_at' => $data['due_at'],
            'recipients' => $recipients,
            'created_by' => $request->user()?->id,
        ]);

        return response()->json([
            'reminder' => $reminder->load([
                'task:id,title,type,column_id',
                'client:id,company_name,contact_person,phone',
            ]),
        ], 201);
    }

    public function markViewed(string $uuid, int $reminderId)
    {
        $reminder = $this->findForBoard($uuid, $reminderId);

        if (!$reminder->viewed_at) {
            $reminder->update(['viewed_at' => now()]);
        }

        return response()->json(['reminder' => $reminder->fresh()]);
    }

    public function complete(string $uuid, int $reminderId)
    {
        $reminder = $this->findForBoard($uuid, $reminderId);

        $reminder->update([
            'completed_at' => $reminder->completed_at ? null : now(),
            'viewed_at' => $reminder->viewed_at ?: now(),
        ]);

        return response()->json(['reminder' => $reminder->fresh()]);
    }

    public function destroy(string $uuid, int $reminderId)
    {
        $this->findForBoard($uuid, $reminderId)->delete();

        return response()->json(['success' => true]);
    }

    private function findForBoard(string $uuid, int $reminderId): ClientReminder
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();

        return ClientReminder::where('board_id', $board->id)
            ->findOrFail($reminderId);
    }
}
