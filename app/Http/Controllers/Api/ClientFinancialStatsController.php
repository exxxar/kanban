<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\Task;
use App\Models\Column;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ClientFinancialStatsController extends Controller
{
    public function show(string $uuid): JsonResponse
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();

        // Получаем порядок колонок для правильной сортировки воронки
        $columnsOrder = Column::where('board_id', $board->id)
            ->pluck('position', 'id')
            ->toArray();

        $tasks = Task::query()
            ->where('board_id', $board->id)
            ->whereHas('client')
            ->with(['client', 'column'])
            ->get();

        $clients = $tasks
            ->pluck('client')
            ->filter()
            ->unique('id')
            ->values();

        $count = $clients->count();
        $clientIds = $clients->pluck('id')->all();

        $actualClientPaid = (float)DB::table('client_payments')
            ->whereIn('client_id', $clientIds)
            ->where('payer', 'client')
            ->sum('amount');

        $actualCompanyPaid = (float)DB::table('client_payments')
            ->whereIn('client_id', $clientIds)
            ->where('payer', 'company')
            ->sum('amount');

        $expectedTotal = round((float)$clients->sum(fn($client) => (float)($client->client_payment_amount ?? 0) + (float)($client->company_payment_amount ?? 0)), 2);

        $sum = static fn($field) => round((float)$clients->sum(fn($client) => (float)($client->{$field} ?? 0)), 2);
        $countBy = static fn($field, $key, $label, $default) => [
            'key' => $key,
            'label' => $label,
            'count' => $clients->filter(fn($client) => ($client->{$field} ?? $default) === $key)->count(),
        ];

        $paymentStatuses = [
            $countBy('payment_status', 'unpaid', 'Не оплачено', 'unpaid'),
            $countBy('payment_status', 'pending', 'Ожидается оплата', 'unpaid'),
            $countBy('payment_status', 'partial', 'Оплачено частично', 'unpaid'),
            $countBy('payment_status', 'paid', 'Оплачено полностью', 'unpaid'),
        ];

        $clientTypes = [
            $countBy('client_type', 'our_business', 'Клиент от нашего бизнеса', 'our_business'),
            $countBy('client_type', 'placement_copay', 'С доплатой за размещение', 'our_business'),
        ];

        // УЛУЧШЕННАЯ ЛОГИКА ВОРОНКИ: сортируем по позиции колонки, а не по количеству
        $stages = $tasks->groupBy('column_id')
            ->map(function ($items, $columnId) use ($columnsOrder) {
                $firstTask = $items->first();
                $position = $columnsOrder[$columnId] ?? 999;
                $title = $firstTask->column?->title ?: 'Без этапа';

                return [
                    'title' => (string)$title,
                    'count' => $items->count(),
                    'placement_total' => round((float)$items->sum(fn($task) => (float)($task->client?->cost ?? 0)), 2),
                    'position' => $position,
                ];
            })
            ->sortBy('position') // Сортируем по порядку этапов в воронке
            ->values();

        return response()->json([
            'summary' => [ // Изменено с 'stats' на 'summary' для совместимости с Vue
                'clients_count' => $count,
                'placement_total' => $sum('cost'),
                'client_payment_total' => $sum('client_payment_amount'),
                'company_payment_total' => $sum('company_payment_amount'),
                'actual_client_paid' => round($actualClientPaid, 2),
                'actual_company_paid' => round($actualCompanyPaid, 2),
                'actual_paid_total' => round($actualClientPaid + $actualCompanyPaid, 2),
                'outstanding_total' => round(max(0, $expectedTotal - $actualClientPaid - $actualCompanyPaid), 2),
                'payment_statuses' => $paymentStatuses,
                'client_types' => $clientTypes,
                'contracts_signed' => $clients->where('contract_status', 'signed')->count(),
                'contracts_sent' => $clients->where('contract_status', 'sent')->count(),
                'acts_signed' => $clients->where('act_status', 'signed')->count(),
                'acts_sent' => $clients->where('act_status', 'sent')->count(),
                'stages' => $stages,
            ]
        ]);
    }
}
