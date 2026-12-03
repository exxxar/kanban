<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\Client;
use Illuminate\Http\Request;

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
            ->with('column:id,title')
            ->orderBy('position')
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
     * Создать клиента без создания задачи.
     * POST /api/boards/{uuid}/clients
     */
    public function store(Request $request, string $uuid)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate($this->clientRules());
        abort_unless(\App\Models\Column::where('board_id', $board->id)->whereKey($validated['column_id'])->exists(), 422, 'Колонка не принадлежит этой доске');

        $client = new Client($validated);
        $client->board_id = $board->id;
        $client->position = (int) ($validated['position'] ?? Client::where('column_id', $validated['column_id'] ?? null)->max('position') + 1);
        $client->save();

        return response()->json([
            'success' => true,
            'message' => 'Клиент создан',
            'client' => $client->fresh()->load(['column:id,title'])->loadCount('tasks'),
        ], 201);
    }

    /**
     * Обновить клиента без изменения его задач.
     * PUT /api/boards/{uuid}/clients/{clientId}
     */
    public function update(Request $request, string $uuid, int $clientId)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();
        $client = Client::where('board_id', $board->id)->findOrFail($clientId);
        $validated = $request->validate($this->clientRules());
        abort_unless(\App\Models\Column::where('board_id', $board->id)->whereKey($validated['column_id'])->exists(), 422, 'Колонка не принадлежит этой доске');

        $client->fill($validated);
        $client->save();

        return response()->json([
            'success' => true,
            'message' => 'Клиент обновлён',
            'client' => $client->fresh()->load(['column:id,title'])->loadCount('tasks'),
        ]);
    }

    public function destroy(string $uuid, int $clientId)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();
        $client = Client::where('board_id', $board->id)->findOrFail($clientId);
        // Связанные задачи не удаляются: client_id обнуляется.
        $client->tasks()->update(['client_id' => null]);
        $client->delete();
        return response()->json(['success' => true, 'message' => 'Клиент удалён']);
    }

    private function clientRules(): array
    {
        return [
            'column_id' => ['required', 'integer', 'exists:columns,id'],
            'position' => ['nullable', 'integer', 'min:0'],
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
