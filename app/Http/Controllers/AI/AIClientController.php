<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\Task;
use App\Services\OpenRouterService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class AIClientController extends Controller
{
    public function analyze(Request $request, OpenRouterService $openRouter)
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'min:5', 'max:20000'],
            'board_uuid' => ['required', 'string', 'exists:boards,uuid'],
        ]);

        // UUID доски нужен для проверки существования и привязки запроса к CRM-контексту.
        Board::where('uuid', $validated['board_uuid'])->firstOrFail();

        try {
            $result = $openRouter->extractClients($validated['text']);
        } catch (Throwable $e) {
            report($e);
            return response()->json([
                'message' => config('app.debug') ? $e->getMessage() : 'Не удалось выполнить AI-анализ. Проверьте настройки OpenRouter и попробуйте ещё раз.',
            ], 502);
        }

        // Защита от некорректного/чрезмерного ответа модели.
        $result['clients'] = array_slice($result['clients'] ?? [], 0, 50);

        return response()->json($result);
    }

    public function analyzeTask(Request $request, OpenRouterService $openRouter)
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'min:5', 'max:12000'],
            'board_uuid' => ['required', 'string', 'exists:boards,uuid'],
        ]);
        Board::where('uuid', $validated['board_uuid'])->firstOrFail();
        try {
            $result = $openRouter->extractTask($validated['text']);
        } catch (Throwable $e) {
            report($e);
            return response()->json([
                'message' => config('app.debug') ? $e->getMessage() : 'Не удалось выполнить AI-анализ задачи. Проверьте настройки OpenRouter и попробуйте ещё раз.',
            ], 502);
        }
        if (empty($result['task']['title'])) {
            return response()->json(['message' => 'AI не смог определить название задачи. Добавьте больше подробностей.'], 422);
        }
        return response()->json($result);
    }

    public function improveNote(Request $request, OpenRouterService $openRouter)
    {
        $validated = $request->validate([
            'board_uuid' => ['required', 'string', 'exists:boards,uuid'],
            'title' => ['nullable', 'string', 'max:255'],
            'text' => ['required', 'string', 'min:3', 'max:20000'],
        ]);
        Board::where('uuid', $validated['board_uuid'])->firstOrFail();
        // Теги не нужны модели: передаём текстовое содержимое, чтобы AI не мог вернуть произвольную разметку.
        $plainText = trim(strip_tags($validated['text']));
        try {
            return response()->json(['content' => $openRouter->improveNote($validated['title'] ?? '', $plainText)]);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['message' => config('app.debug') ? $e->getMessage() : 'Не удалось улучшить заметку. Проверьте настройки OpenRouter.'], 502);
        }
    }

    /**
     * Проверка потенциальных дублей перед импортом AI-клиентов.
     * Сравнение ограничено текущей доской CRM.
     */
    public function checkDuplicates(Request $request)
    {
        $validated = $request->validate([
            'board_uuid' => ['required', 'string', 'exists:boards,uuid'],
            'clients' => ['required', 'array', 'min:1', 'max:50'],
            'clients.*.company_name' => ['nullable', 'string', 'max:255'],
            'clients.*.contact_person' => ['nullable', 'string', 'max:255'],
            'clients.*.phone' => ['nullable', 'string', 'max:50'],
        ]);

        $board = Board::where('uuid', $validated['board_uuid'])->firstOrFail();
        $existing = Task::where('board_id', $board->id)
            ->where('type', 2)
            ->with('client')
            ->get()
            ->filter(fn ($task) => $task->client)
            ->values();

        $normalize = static function ($value) {
            return mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', trim((string) $value)));
        };
        $normalizePhone = static function ($value) {
            $digits = preg_replace('/\D/', '', (string) $value);
            return strlen($digits) >= 10 ? substr($digits, -10) : $digits;
        };

        $results = [];
        foreach ($validated['clients'] as $index => $candidate) {
            $phone = $normalizePhone($candidate['phone'] ?? '');
            $company = $normalize($candidate['company_name'] ?? '');
            $person = $normalize($candidate['contact_person'] ?? '');
            $match = null;
            $matchType = null;

            foreach ($existing as $task) {
                $client = $task->client;
                $existingPhone = $normalizePhone($client->phone ?? '');
                $existingCompany = $normalize($client->company_name ?? '');
                $existingPerson = $normalize($client->contact_person ?? '');

                if ($phone && strlen($phone) >= 10 && $existingPhone === $phone) {
                    $match = $task; $matchType = 'phone'; break;
                }
                if ($company && strlen($company) >= 4 && $existingCompany === $company) {
                    $match = $task; $matchType = 'company'; break;
                }
                if ($person && strlen($person) >= 5 && $existingPerson === $person && (!$company || !$existingCompany || $company === $existingCompany)) {
                    $match = $task; $matchType = 'contact'; break;
                }
            }

            $results[] = [
                'index' => $index,
                'is_duplicate' => (bool) $match,
                'match_type' => $matchType,
                'matched_task' => $match ? [
                    'task_id' => $match->id,
                    'title' => $match->title,
                    'column_id' => $match->column_id,
                    'client' => [
                        'company_name' => $match->client->company_name,
                        'contact_person' => $match->client->contact_person,
                        'phone' => $match->client->phone,
                    ],
                ] : null,
            ];
        }

        return response()->json(['duplicates' => $results]);
    }

}
