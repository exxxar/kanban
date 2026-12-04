<?php

namespace App\Http\Controllers;

use App\Events\BoardUpdated;
use App\Models\Board;
use App\Models\Column;
use App\Models\Client;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\TaskCreatedMail;

class KanbanController extends Controller
{
    public function getBoard($uuid)
    {

        // Загружаем доску и колонки в правильном порядке
        $board = Board::where('uuid', $uuid)
            ->with([
                'columns' => function ($q) {
                    $q->orderBy('position', 'asc');
                }
            ])
            ->firstOrFail();


        // Первая колонка доски
        $firstColumn = $board->columns->first();

        // Если есть хотя бы одна колонка —
        // переносим в неё клиентов без column_id
        if ($firstColumn) {
            Client::where('board_id', $board->id)
                ->whereNull('column_id')
                ->update([
                    'column_id' => $firstColumn->id
                ]);
        }

        // Повторно загружаем данные доски
        $board->load([
            'columns' => function ($q) {
                $q->withCount('tasks')
                    ->orderBy('position', 'asc');
            },

            'columns.clients' => function ($q) {
                $q->withCount('tasks')
                    ->orderBy('position', 'asc');
            },

            'columns.tasks' => function ($q) {
                $q->withCount('comments')
                    ->orderBy('position', 'asc');
            }
        ]);

        // Ограничиваем количество загружаемых задач,
        // но не затрагиваем счётчик tasks_count
        $board->columns->each(function ($column) {
            $column->setRelation(
                'tasks',
                $column->tasks->take(5)
            );
        });

        return $board;
    }

    public function duplicate(Task $task)
    {
        $newTask = Task::create([
            'board_id' => $task->board_id,
            'column_id' => $task->column_id,
            'client_id' => $task->client_id,
            'title' => $task->title . ' (копия)',
            'description' => $task->description,
            'priority' => $task->priority,
            'due_date' => $task->due_date,
            'labels' => $task->labels,
            'position' => Task::where('column_id', $task->column_id)->count()
        ]);

        // копируем теги
        if ($task->tags()->exists()) {
            $newTask->tags()->sync($task->tags->pluck('id'));
        }


        return $newTask->load('tags');
    }


    public function createBoard(Request $request)
    {
        return Board::create([
            'uuid' => Str::uuid(),
            'title' => $request->title,
            'description' => $request->description,
            'owner_id' => $request->user()?->id,
            'config' => $request->config ?? []
        ]);
    }


    public function index()
    {
        return Column::with('tasks')
            ->orderBy('position')
            ->get();
    }

    public function storeColumn(Request $request, $uuid)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();

        return $board->columns()->create([
            'title' => $request->title,
            'position' => $board->columns()->count(),
            'thread' => $board->columns()->count(),
            'can_remove' => true
        ]);
    }


    public function updateColumn(Request $request, Column $column)
    {
        $column->update($request->only('title', 'position'));
        return $column;
    }

    public function deleteColumn(Column $column)
    {
        if ($column->can_remove) {
            $column->delete();
            return response()->json(['status' => 'ok']);
        } else
            abort(400, 'Запрещено удаление, 400');
    }

    public function storeTask(Request $request, $uuid)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'column_id' => ['required', 'integer', 'exists:columns,id'],
            'type' => ['nullable', 'integer', 'in:1,2,3,4,5,6'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'priority' => ['nullable', 'string', 'in:low,medium,high'],
            'description' => ['nullable', 'string'],
            'due_date' => ['nullable', 'date'],
            'labels' => ['nullable', 'array'],
            'subtasks' => ['nullable', 'array'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'custom_data' => ['nullable', 'array'],

            // Обратная совместимость со старой формой клиентской задачи.
            'client' => ['nullable', 'array'],
            'client.company_name' => ['nullable', 'string', 'max:255'],
            'client.phone' => ['nullable', 'string', 'max:255'],
            'client.contact_person' => ['nullable', 'string', 'max:255'],
            'client.source' => ['nullable', 'string', 'max:255'],
            'client.address' => ['nullable', 'string'],
            'client.links' => ['nullable', 'array'],
            'client.deal_comment' => ['nullable', 'string'],
            'client.partner' => ['nullable', 'string', 'max:255'],
            'client.cost' => ['nullable', 'numeric', 'min:0'],
            'client.placement_type' => ['nullable', 'string', 'max:255'],
            'client.custom_data' => ['nullable', 'array'],
        ]);

        $board = Board::where('uuid', $uuid)->firstOrFail();

        // Не позволяем добавлять задачу в колонку другой доски.
        $column = Column::where('id', $data['column_id'])
            ->where('board_id', $board->id)
            ->firstOrFail();

        $task = DB::transaction(function () use ($data, $board, $column) {
            $clientId = null;

            if (!empty($data['client_id'])) {
                // Клиент должен принадлежать именно этой доске.
                $client = Client::where('board_id', $board->id)
                    ->findOrFail($data['client_id']);
                $clientId = $client->id;
            } elseif (($data['type'] ?? null) == 2 && !empty($data['client'])) {
                // Совместимость со старым запросом, который передавал client внутри задачи.
                // Клиент всё равно создаётся отдельно и привязывается через tasks.client_id.
                $client = new Client($data['client']);
                $client->board_id = $board->id;
                $client->save();
                $clientId = $client->id;
            }

            Task::where('board_id', $board->id)
                ->where('column_id', $column->id)
                ->increment('position');

            $task = $board->tasks()->create([
                'column_id' => $column->id,
                'board_id' => $board->id,
                'client_id' => $clientId,
                'title' => $data['title'],
                'description' => $data['description'] ?? '',
                'priority' => $data['priority'] ?? 'low',
                'due_date' => $data['due_date'] ?? null,
                'labels' => $data['labels'] ?? [],
                'subtasks' => $data['subtasks'] ?? [],
                'custom_data' => $data['custom_data'] ?? [],
                'type' => $data['type'] ?? 1,
                'position' => 0,
            ]);

            if (!empty($data['tag_ids'])) {
                $task->tags()->sync($data['tag_ids']);
            }

            return $task->load(['tags', 'client']);
        });

        try {
            Mail::to('owner@example.com')->send(new TaskCreatedMail($task));
        } catch (\Exception $e) {
            Log::error('Mail Error: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'task' => $task,
        ], 201);
    }

    public function updateTask(Request $request, Task $task)
    {
        $isClient = (int) $request->input('type', 0) === 2;

        $rules = [
            'column_id' => 'required|exists:columns,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => 'nullable|string|in:low,medium,high',
            'due_date' => 'nullable|date',
            'labels' => 'nullable|array',
            'subtasks' => 'nullable|array',
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => 'exists:tags,id',
            'custom_data' => 'nullable|array',
            'client_id' => 'sometimes|nullable|integer|exists:clients,id',

        ];

        if ($isClient && $request->has('client')) {
            $rules['client'] = 'required|array';
            $rules['client.company_name'] = 'nullable|string|max:255';
            $rules['client.contact_person'] = 'nullable|string|max:255';
            $rules['client.phone'] = 'nullable|string|max:50';
            $rules['client.source'] = 'nullable|string|max:255';
            $rules['client.address'] = 'nullable|string';
            $rules['client.placement_type'] = 'nullable|string|max:255';
            $rules['client.cost'] = 'nullable|numeric|min:0';
            $rules['client.partner'] = 'nullable|string|max:255';
            $rules['client.deal_comment'] = 'nullable|string';
            $rules['client.links'] = 'nullable|array';
            $rules['client.custom_data'] = 'nullable|array';
            $rules['client.client_type'] = 'nullable|in:our_business,placement_copay';
            $rules['client.client_payment_amount'] = 'nullable|numeric|min:0';
            $rules['client.company_payment_amount'] = 'nullable|numeric|min:0';
            $rules['client.payment_status'] = 'nullable|in:unpaid,pending,partial,paid';
            $rules['client.contract_status'] = 'nullable|in:not_prepared,sent,signed';
            $rules['client.act_status'] = 'nullable|in:not_prepared,sent,signed';
        }
        $validated = $request->validate($rules);

        return DB::transaction(function () use ($task, $validated, $isClient) {
            // Обновляем задачу
            $task->update([
                'column_id' => $validated['column_id'],
                'title' => $validated['title'],
                'description' => $validated['description'] ?? '',
                'priority' => $validated['priority'] ?? 'low',
                'due_date' => $validated['due_date'] ?? null,
                'labels' => $validated['labels'] ?? [],
                'subtasks' => $validated['subtasks'] ?? [],
                'custom_data' => $validated['custom_data'] ?? [], // ← НОВОЕ
            ]);

            // При выборе клиента связываем задачу через tasks.client_id.
            // null означает явное снятие привязки.
            if (array_key_exists('client_id', $validated)) {
                if ($validated['client_id'] === null) {
                    $task->client_id = null;
                } else {
                    $client = Client::where('board_id', $task->board_id)
                        ->findOrFail($validated['client_id']);
                    $task->client_id = $client->id;
                }
                $task->save();
            }

            // Синхронизируем теги
            $task->tags()->sync($validated['tag_ids'] ?? []);

            // Обновляем или создаём запись клиента, не создавая вторую копию.
            if ($isClient && isset($validated['client'])) {
                $client = $task->client;

                if (!$client) {
                    $client = new Client();
                    $client->board_id = $task->board_id;
                }

                $fillable = array_flip($client->getFillable());
                $clientAttributes = array_intersect_key($validated['client'], $fillable);
                $client->fill($clientAttributes);
                $client->save();

                $task->client_id = $client->id;
                $task->save();
            }

            // Перезагружаем всё с нуля из БД
            return $task->refresh()->load(['tags', 'client', 'messages'])->loadCount('comments');
        });
    }

    /**
     * Удаление обычной задачи.
     *
     * Если это старая карточка клиента (type = 2), удаляем также
     * связанную запись клиента. Обычные задачи (type = 1 и другие)
     * не удаляют клиента, даже если у них заполнен client_id.
     */
    public function deleteTask(Task $task)
    {
        return DB::transaction(function () use ($task) {
            $client = ((int) $task->type === 2)
                ? $task->client
                : null;

            $task->delete();

            if ($client) {
                // Не оставляем у других задач ссылку на удаляемого клиента.
                Task::where('client_id', $client->id)
                    ->update(['client_id' => null]);

                $client->delete();
            }

            return response()->json(['status' => 'ok']);
        });
    }

    /**
     * Удаление самостоятельной карточки клиента с доски.
     * Связанные задачи сохраняются, но отвязываются от клиента.
     */
    public function deleteClient(Request $request, $uuid, $clientId)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();

        return DB::transaction(function () use ($board, $clientId) {
            $client = Client::where('board_id', $board->id)
                ->whereKey($clientId)
                ->firstOrFail();

            Task::where('client_id', $client->id)
                ->update(['client_id' => null]);

            $client->delete();

            return response()->json([
                'status' => 'ok',
                'deleted_client_id' => (int) $client->id,
            ]);
        });
    }

    public function moveTask(Request $request)
    {
        $task = Task::find($request->task_id);

        if (is_null($task))
            throw new \HttpException("Task Not Found", 404);

        $task->update([
            'column_id' => $request->to_column_id ?? $request->column_id,
            'position' => $request->position ?? 0
        ]);

        return $task;
    }


    public function renameColumn(Request $request, Column $column)
    {
        $request->validate([
            'title' => 'required|string|max:255'
        ]);

        $column->update([
            'title' => $request->title
        ]);

        return $column;
    }

}
