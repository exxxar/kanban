<?php

namespace App\Http\Controllers;

use App\Exports\BoardExport;
use App\Mail\TaskCreatedMail;
use App\Models\Board;
use App\Models\Client;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class BoardController extends Controller
{
    public function getBoard($uuid)
    {
        $board = Board::where('uuid', $uuid)
            ->with(['columns.clients', 'columns.tasks' => function ($query) {
                $query->orderBy('position');
            }])
            ->firstOrFail();

        return response()->json([
            'id' => $board->id,
            'uuid' => $board->uuid,
            'title' => $board->title,
            'config' => $board->config ?? [],
            'columns' => $board->columns,
        ]);
    }

    public function getLeadSources($uuid)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();

        $sources = Client::where('board_id', $board->id)
            ->whereNotNull('source')
            ->where('source', '!=', '')
            ->distinct()
            ->pluck('source')
            ->values();

        return response()->json(['sources' => $sources]);
    }

    public function show(Request $request, $uuid)
    {
        $board = Board::where('uuid', $uuid)->first();

        // Если доски ещё нет, создаём её и сразу назначаем владельца.
        if (!$board) {
            $board = Board::create([
                'uuid' => $uuid ?: (string) Str::uuid(),
                'title' => 'Моя доска',
                'owner_id' => $request->user()?->id,
                'description' => 'Личная канбан-доска',
            ]);

            $defaultColumns = [
                'Отзывы',
                'Начисления баллов',
                'Вопросы',
                'Конкурсы',
                'Заказы',
                'Вывод средств',
                'Доставка',
                'Ответы',
                'Обратная связь',
            ];

            $board->columns()->create([
                'title' => 'По умолчанию',
                'position' => 0,
                'can_remove' => false,
                'thread' => 0,
            ]);

            foreach ($defaultColumns as $index => $title) {
                $board->columns()->create([
                    'title' => $title,
                    'position' => $index + 1,
                    'thread' => $index + 1,
                ]);
            }

            return redirect('/board/' . $board->uuid);
        }

        $boardId = $board->id;


        $board->load([
            // Только колонки текущей доски
            'columns' => function ($query) use ($boardId) {
                $query
                    ->where('board_id', $boardId)
                    ->withCount([
                        'tasks' => function ($taskQuery) use ($boardId) {
                            $taskQuery->where('board_id', $boardId);
                        }
                    ])
                    ->orderBy('position', 'desc');
            },

            // Только клиенты текущей доски
            'columns.clients' => function ($query) use ($boardId) {
                $query
                    ->where('board_id', $boardId)
                    ->orderBy('position', 'desc');
            },

            // Только задачи текущей доски
            'columns.tasks' => function ($query) use ($boardId) {
                $query
                    ->where('board_id', $boardId)
                    ->withCount('comments')
                    ->orderBy('position', 'desc');
            },
        ]);

// Оставляем максимум 5 задач в каждой колонке
        $board->columns->each(function ($column) {
            $column->setRelation(
                'tasks',
                $column->tasks->take(5)
            );
        });

        Inertia::share([
            'board_uuid' => $board->uuid
        ]);

        return Inertia::render('Board/MainBoard', [
            'board' => $board,
            'vapidPublicKey' => config('webpush.vapid.public_key'),
        ]);
    }

    public function join(Request $request)
    {
        $request->validate(['key' => 'required|string|max:512']);

        $key = trim($request->input('key'));

        if (preg_match('/board\/([a-zA-Z0-9-]{36})/', $key, $matches)) {
            $key = $matches[1];
        }

        $key = substr($key, 0, 36);

        $board = Board::where('uuid', $key)->first();

        if (!$board) {
            $board = Board::create([
                'uuid' => $key,
                'title' => 'Новая доска',
                'description' => 'Выберите шаблон',
                'owner_id' => $request->user()?->id,
            ]);
        } elseif (!$board->owner_id && !$this->isBoardClosed($board) && $request->user()) {
            // Для старой открытой доски, созданной через join без владельца,
            // владелец назначается только если он ещё не определён.
            $board->owner_id = $request->user()->id;
            $board->save();
        }

        return response()->json([
            'status' => 'success',
            'redirect_url' => route('board.show', ['uuid' => $board->uuid]),
        ]);
    }

    private function isBoardClosed(Board $board): bool
    {
        return (bool) data_get($board->config ?? [], 'access.closed', false);
    }

    public function update(Request $request, $uuid)
    {
        $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $board = Board::where('uuid', $uuid)->firstOrFail();
        $board->update(['title' => $request->title]);

        return response()->json($board);
    }

    public function testWebhook(Request $request)
    {
        $request->validate(['url' => 'required|url']);

        $task = new Task([
            'title' => 'Тестовая задача через маршрут',
            'description' => 'Это описание тестовой задачи для проверки вебхука.',
            'priority' => 'medium',
        ]);

        $response = Http::post($request->url, [
            'task_id' => $task->id,
            'message' => 'Сообщение',
            'sender' => 'Отправитель',
            'payload' => $task->data ?? [],
        ]);

        return response()->json([
            'status' => 'ok',
            'type' => 'webhook_test',
            'received' => $response,
            'message' => 'Webhook успешно получен (заглушка)',
        ]);
    }

    public function testEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $task = new Task([
            'title' => 'Тестовая задача через маршрут',
            'description' => 'Это описание тестовой задачи для проверки HTML-шаблона письма.',
            'priority' => 'medium',
        ]);

        $recipient = $request->email;

        try {
            Mail::to($recipient)->send(new TaskCreatedMail($task));
            $message = "Письмо успешно отправлено на {$recipient}! Проверьте Mailpit или вашу почту.";
        } catch (\Throwable $e) {
            $message = 'Ошибка при отправке: ' . $e->getMessage();
        }

        return response()->json([
            'status' => 'ok',
            'type' => 'email_test',
            'received' => $request->all(),
            'message' => $message,
        ]);
    }

    public function setConfig(Request $request, $uuid)
    {
        $validated = $request->validate([
            'webhook_url' => 'nullable|url',
            'email_for_notification' => 'nullable|email',
            'need_email_notification' => 'boolean',

            'linked_boards' => 'nullable|array',
            'linked_boards.*.url' => 'required|string',
            'linked_boards.*.title' => 'nullable|string',
            'linked_boards.*.uuid' => 'nullable|string',

            'custom_categories' => 'nullable|array',
            'custom_categories.*.id' => 'nullable|numeric',
            'custom_categories.*.name' => 'required|string',
            'custom_categories.*.key' => 'required|string',
            'custom_categories.*.icon' => 'nullable|string',

            'custom_fields' => 'nullable|array',
            'custom_fields.*.id' => 'nullable|numeric',
            'custom_fields.*.title' => 'required|string',
            'custom_fields.*.icon' => 'nullable|string',
            'custom_fields.*.color' => 'nullable|string',
            'custom_fields.*.target' => 'required|in:task,client',
            'custom_fields.*.fields' => 'nullable|array',
            'custom_fields.*.fields.*.label' => 'required|string',
            'custom_fields.*.fields.*.name' => 'required|string|regex:/^[a-z0-9_]+$/',
            'custom_fields.*.fields.*.type' => 'required|in:text,number,date,email,url,textarea',
        ]);

        $board = Board::where('uuid', $uuid)->firstOrFail();

        $board->update([
            'config' => array_merge($board->config ?? [], $validated),
        ]);

        return response()->json($board->config);
    }

    public function export(Board $board)
    {
        return Excel::download(new BoardExport($board), "board_{$board->id}.xlsx");
    }

    public function refreshUuid(Request $request, $uuid)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();

        $newUuid = (string) Str::uuid();
        $board->uuid = $newUuid;
        $board->save();

        return response()->json([
            'status' => 'success',
            'new_uuid' => $newUuid,
            'redirect_url' => '/board/' . $newUuid,
        ]);
    }
}
