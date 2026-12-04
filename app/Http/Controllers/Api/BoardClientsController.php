<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\Client;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BoardClientsController extends Controller
{
    /**
     * Каталог самостоятельных клиентов доски.
     * Клиент существует независимо от наличия задач.
     *
     * GET /api/boards/{uuid}/clients
     */
    public function index(Request $request, string $uuid)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();
        $perPage = min(max((int) $request->query('per_page', 200), 1), 500);

        $clients = Client::query()
            ->where('board_id', $board->id)
            ->withCount('tasks')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $items = collect($clients->items())->map(function (Client $client) {
            $item = $client->toArray();
            // Compatibility with the previous response, where each list item
            // contained the actual client under the `client` key.
            $item['client'] = $client->toArray();
            return $item;
        })->values();

        return response()->json([
            'success' => true,
            'clients' => $items,
            'pagination' => [
                'current_page' => $clients->currentPage(),
                'last_page' => $clients->lastPage(),
                'per_page' => $clients->perPage(),
                'total' => $clients->total(),
            ],
        ]);
    }

    /**
     * Создать клиента вместе с задачей.
     * POST /api/boards/{uuid}/clients
     */
    public function store(Request $request, string $uuid)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();

        $validated = $request->validate($this->clientRules());



        return DB::transaction(function () use ($validated, $board) {

            // Создаём клиента
            $client = new Client($validated);
            $client->board_id = $board->id;
            $client->save();


            // Определяем колонку задачи
            $taskColumnId = $client->column_id;

            // Создаём связанную задачу
            $task = Task::create([
                'board_id' => $board->id,
                'column_id' => $taskColumnId,
                'client_id' => $client->id,
                'title' => $client->company_name ?: 'Новый клиент',
                'description' => $client->deal_comment,
                'type' => 2,
                'priority' => 'medium',
                'position' => 0,
                'labels' => [],
                'attachments' => [],
                'subtasks' => [],
                'custom_data' => [],
                'data' => [],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Клиент и задача успешно созданы',
                'client' => $client->fresh()->loadCount('tasks'),
                'task' => $task->fresh(),
            ], 201);
        });
    }

    /**
     * Обновить клиента без изменения его задач.
     * PUT /api/boards/{uuid}/clients/{clientId}
     */
    public function update(Request $request, string $uuid, int $clientId)
    {

        $board = Board::where('uuid', $uuid)->firstOrFail();

        $client = Client::where('board_id', $board->id)
            ->findOrFail($clientId);



        $validated = $request->validate($this->clientRules());
        // Отдельно обновляем этап и позицию.
        if (array_key_exists('column_id', $validated)) {
            $client->column_id = $validated['column_id'];
            unset($validated['column_id']);
        }

        if (array_key_exists('position', $validated)) {
            $client->position = $validated['position'];
            unset($validated['position']);
        }

        // Остальные поля клиента.
        $client->fill($validated);

        $client->save();

        $client->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Клиент обновлён',
            'client' => $client->loadCount('tasks'),
        ]);
    }

    /**
     * Удалить клиента с доски.
     * Старые карточки type=0/2 удаляются вместе с клиентом,
     * обычные задачи сохраняются, но отвязываются от клиента.
     *
     * DELETE /api/boards/{uuid}/clients/{clientId}
     */
    public function destroy(string $uuid, int $taskId)
    {

        $board = Board::where('uuid', $uuid)->firstOrFail();


        // Должно быть: сначала ищем задачу
        $task = Task::where('board_id', $board->id)
            ->with('client')
            ->findOrFail($taskId);

        $client = $task->client;

        DB::transaction(function () use ($client) {
            Task::where('board_id', $client->board_id)
                ->where('client_id', $client->id)
                ->whereIn('type', [0, 2])
                ->delete();

            // Не удаляем обычные задачи, только снимаем привязку к клиенту.
            Task::where('board_id', $client->board_id)
                ->where('client_id', $client->id)
                ->update(['client_id' => null]);

            $client->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Клиент удалён',
            'client_id' => $client->id,
        ]);
    }

    private function clientRules(): array
    {
        return [
            'column_id' => [
                'sometimes',
                'required',
                'integer'
            ],
            'position' => ['sometimes', 'integer', 'min:0'],

            'source' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'links' => ['nullable', 'array'],
            'custom_data' => ['nullable', 'array'],
            'interaction_stage' => ['nullable', 'string', 'max:255'],
            'deal_comment' => ['nullable', 'string'],
            'partner' => ['nullable', 'string', 'max:255'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'placement_type' => ['nullable', 'string', 'max:255'],
            'client_type' => ['sometimes', 'required', 'in:our_business,placement_copay'],
            'client_payment_amount' => ['nullable', 'numeric', 'min:0'],
            'company_payment_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_status' => ['sometimes', 'required', 'in:unpaid,pending,partial,paid'],
            'contract_status' => ['sometimes', 'required', 'in:not_prepared,sent,signed'],
            'act_status' => ['sometimes', 'required', 'in:not_prepared,sent,signed'],
        ];
    }
}
