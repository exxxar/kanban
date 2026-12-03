<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\Client;
use App\Models\Column;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $tasks = Task::with(['tags', 'client', 'comments', 'messages'])
            ->withCount('comments')
            ->orderByDesc('created_at')
            ->paginate(50);

        return response()->json([
            'success' => true,
            'tasks' => $tasks->items(),
            'pagination' => [
                'current_page' => $tasks->currentPage(),
                'last_page' => $tasks->lastPage(),
                'total' => $tasks->total(),
            ],
        ]);
    }

    public function indexByBoard(Request $request, string $boardUuid)
    {
        $board = Board::where('uuid', $boardUuid)->firstOrFail();

        $tasks = Task::where('board_id', $board->id)
            ->with(['tags', 'client', 'comments', 'messages'])
            ->withCount('comments')
            ->orderBy('column_id')
            ->orderBy('position')
            ->get();

        return response()->json([
            'success' => true,
            'tasks' => $tasks,
        ]);
    }

    public function indexByColumn(Request $request, int $columnId)
    {
        $tasks = Task::where('column_id', $columnId)
            ->with(['tags', 'client', 'comments', 'messages'])
            ->withCount('comments')
            ->orderBy('position')
            ->get();

        return response()->json([
            'success' => true,
            'tasks' => $tasks,
        ]);
    }

    public function store(Request $request, string $boardUuid)
    {
        $board = Board::where('uuid', $boardUuid)->firstOrFail();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'column_id' => ['required', 'integer', 'exists:columns,id'],
            'type' => ['sometimes', 'integer'],
            'priority' => ['sometimes', 'string', 'in:low,medium,high'],
            'description' => ['nullable', 'string'],
            'due_date' => ['nullable', 'date'],
            'labels' => ['sometimes', 'array'],
            'subtasks' => ['sometimes', 'array'],
            'custom_data' => ['sometimes', 'array'],
            'tag_ids' => ['sometimes', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'client' => ['sometimes', 'array'],
        ]);

        // A task must be placed in a column belonging to the selected board.
        $column = Column::where('id', $validated['column_id'])
            ->where('board_id', $board->id)
            ->firstOrFail();

        $task = DB::transaction(function () use ($validated, $board, $column) {
            $client = null;

            if (!empty($validated['client_id'])) {
                $client = Client::where('board_id', $board->id)
                    ->findOrFail($validated['client_id']);

                if (!empty($validated['client'])) {
                    $client->fill($this->filterClientAttributes($validated['client'], $client));
                    $client->save();
                }
            } elseif (!empty($validated['client'])) {
                $client = new Client();
                $client->board_id = $board->id;
                $client->fill($this->filterClientAttributes($validated['client'], $client));
                $client->save();
            }

            $task = new Task();
            $task->board_id = $board->id;
            $task->column_id = $column->id;
            $task->title = $validated['title'];
            $task->type = $validated['type'] ?? (!empty($client) ? 2 : 0);
            $task->priority = $validated['priority'] ?? 'low';
            $task->description = $validated['description'] ?? '';
            $task->due_date = $validated['due_date'] ?? null;
            $task->labels = $validated['labels'] ?? [];
            $task->subtasks = $validated['subtasks'] ?? [];

            if (array_key_exists('custom_data', $validated)) {
                $task->custom_data = $validated['custom_data'];
            }

            // Relationship direction: Client hasMany Tasks; Task belongsTo Client.
            $task->client_id = $client?->id;
            $task->save();

            if (isset($validated['tag_ids'])) {
                $task->tags()->sync($validated['tag_ids']);
            }

            return $task;
        });

        return response()->json([
            'success' => true,
            'task' => $task->fresh()->load(['client', 'tags']),
        ], 201);
    }

    public function update(Request $request, int $taskId)
    {
        $task = Task::with('client')->findOrFail($taskId);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'priority' => ['sometimes', 'in:low,medium,high'],
            'due_date' => ['sometimes', 'nullable', 'date'],
            'column_id' => ['sometimes', 'nullable', 'integer', 'exists:columns,id'],
            'labels' => ['sometimes', 'array'],
            'tag_ids' => ['sometimes', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'subtasks' => ['sometimes', 'array'],
            'custom_data' => ['sometimes', 'array'],
            'client_id' => ['sometimes', 'nullable', 'integer', 'exists:clients,id'],
            'client' => ['sometimes', 'array'],
        ]);

        DB::transaction(function () use ($task, $validated) {
            // Do not pass nested client data into Task::update().
            $taskAttributes = collect($validated)->except([
                'client',
                'client_id',
                'tag_ids',
            ])->all();

            if (array_key_exists('column_id', $taskAttributes) && $taskAttributes['column_id'] !== null) {
                $column = Column::where('id', $taskAttributes['column_id'])
                    ->where('board_id', $task->board_id)
                    ->firstOrFail();
            }

            if (!empty($taskAttributes)) {
                $task->update($taskAttributes);
            }

            if (array_key_exists('client_id', $validated)) {
                // Explicit client_id: attach only a client from the same board or detach.
                if ($validated['client_id'] === null) {
                    $task->client_id = null;
                } else {
                    $client = Client::where('board_id', $task->board_id)
                        ->findOrFail($validated['client_id']);
                    $task->client_id = $client->id;
                }
            }

            if (array_key_exists('client', $validated)) {
                $client = $task->client;

                if (!$client && !empty($validated['client'])) {
                    $client = new Client();
                    $client->board_id = $task->board_id;
                }

                if ($client) {
                    $client->fill($this->filterClientAttributes($validated['client'], $client));
                    $client->save();
                    $task->client_id = $client->id;
                }
            }

            $task->save();

            if (isset($validated['tag_ids'])) {
                $task->tags()->sync($validated['tag_ids']);
            }
        });

        return response()->json([
            'success' => true,
            'task' => $task->fresh()->load(['tags', 'client']),
        ]);
    }

    public function show(int $taskId)
    {
        $task = Task::with(['tags', 'client', 'comments', 'messages'])
            ->withCount('comments')
            ->findOrFail($taskId);

        return response()->json([
            'success' => true,
            'task' => $task,
        ]);
    }

    public function destroy(int $taskId)
    {
        DB::transaction(function () use ($taskId) {
            $task = Task::findOrFail($taskId);

            $task->comments()->delete();
            $task->messages()->delete();
            $task->tags()->detach();

            // Do not delete the Client: other tasks may belong to the same client.
            $task->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Task deleted',
        ]);
    }

    public function duplicate(int $taskId)
    {
        $newTask = DB::transaction(function () use ($taskId) {
            $task = Task::with('tags')->findOrFail($taskId);

            $newTask = $task->replicate();
            $newTask->title = $task->title . ' (копия)';
            $newTask->position = (Task::where('column_id', $task->column_id)->max('position') ?? -1) + 1;

            // replicate() preserves client_id, so the copy belongs to the same client.
            $newTask->save();

            $newTask->tags()->sync($task->tags->pluck('id')->all());

            return $newTask;
        });

        return response()->json([
            'success' => true,
            'task' => $newTask->load(['tags', 'client']),
        ], 201);
    }

    public function markViewed(int $taskId)
    {
        $task = Task::findOrFail($taskId);
        $task->update(['last_viewed_at' => now()]);

        return response()->json([
            'success' => true,
            'last_viewed_at' => $task->last_viewed_at,
        ]);
    }

    public function move(Request $request)
    {
        $validated = $request->validate([
            'task_id' => ['required', 'integer', 'exists:tasks,id'],
            'column_id' => ['required', 'integer', 'exists:columns,id'],
        ]);

        $task = Task::findOrFail($validated['task_id']);
        $targetColumn = Column::findOrFail($validated['column_id']);

        if ((int) $targetColumn->board_id !== (int) $task->board_id) {
            throw ValidationException::withMessages([
                'column_id' => ['The target column must belong to the task board.'],
            ]);
        }

        $maxPosition = $targetColumn->tasks()->max('position') ?? -1;

        $task->update([
            'column_id' => $targetColumn->id,
            'position' => $maxPosition + 1,
        ]);

        return response()->json([
            'success' => true,
            'task' => $task->fresh()->load(['client', 'tags']),
        ]);
    }

    public function reorder(Request $request, int $columnId)
    {
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:tasks,id'],
        ]);

        $column = Column::findOrFail($columnId);

        DB::transaction(function () use ($validated, $columnId, $column) {
            foreach ($validated['order'] as $index => $taskId) {
                Task::where('id', $taskId)
                    ->where('column_id', $columnId)
                    ->where('board_id', $column->board_id)
                    ->update(['position' => $index]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Tasks reordered',
        ]);
    }

    /**
     * Only accept fields declared as fillable on Client.
     * Legacy task_id must never be written: the FK lives in tasks.client_id.
     */
    private function filterClientAttributes(array $attributes, Client $client): array
    {
        $fillable = array_diff($client->getFillable(), [
            'id',
            'task_id',
            'board_id',
            'created_at',
            'updated_at',
        ]);

        return array_intersect_key($attributes, array_flip($fillable));
    }
}
