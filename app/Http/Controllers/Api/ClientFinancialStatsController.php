<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\Client;
use App\Models\Column;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ClientFinancialStatsController extends Controller
{
    public function show(string $uuid): JsonResponse
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();

        // Получаем все колонки доски в правильном порядке.
        $columns = Column::where('board_id', $board->id)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        // Получаем всех клиентов доски, независимо от наличия задач.
        $clients = Client::where('board_id', $board->id)
            ->get();

        $count = $clients->count();

        $clientIds = $clients->pluck('id')->all();

        // Фактические платежи клиентов.
        $actualClientPaid = (float) DB::table('client_payments')
            ->whereIn('client_id', $clientIds)
            ->where('payer', 'client')
            ->sum('amount');

        // Фактические платежи компании.
        $actualCompanyPaid = (float) DB::table('client_payments')
            ->whereIn('client_id', $clientIds)
            ->where('payer', 'company')
            ->sum('amount');

        $actualPaidTotal = $actualClientPaid + $actualCompanyPaid;

        // Плановые суммы.
        $clientPaymentTotal = (float) $clients->sum(
            fn ($client) => (float) ($client->client_payment_amount ?? 0)
        );

        $companyPaymentTotal = (float) $clients->sum(
            fn ($client) => (float) ($client->company_payment_amount ?? 0)
        );

        $expectedTotal = $clientPaymentTotal + $companyPaymentTotal;

        $sum = static function ($field) use ($clients) {
            return round(
                (float) $clients->sum(
                    fn ($client) => (float) ($client->{$field} ?? 0)
                ),
                2
            );
        };

        // Подсчёт статусов.
        $countBy = static function (
            $field,
            $key,
            $label,
            $default
        ) use ($clients) {
            return [
                'key' => $key,
                'label' => $label,
                'count' => $clients->filter(
                    fn ($client) => ($client->{$field} ?? $default) === $key
                )->count(),
            ];
        };

        $paymentStatuses = [
            $countBy('payment_status', 'unpaid', 'Не оплачено', 'unpaid'),
            $countBy('payment_status', 'pending', 'Ожидается оплата', 'unpaid'),
            $countBy('payment_status', 'partial', 'Оплачено частично', 'unpaid'),
            $countBy('payment_status', 'paid', 'Оплачено полностью', 'unpaid'),
        ];

        $clientTypes = [
            $countBy(
                'client_type',
                'our_business',
                'Клиент от нашего бизнеса',
                'our_business'
            ),
            $countBy(
                'client_type',
                'placement_copay',
                'С доплатой за размещение',
                'our_business'
            ),
        ];

        // Воронка строится по clients.column_id, а не tasks.column_id.
        $stages = $columns->map(function ($column) use ($clients) {
            $stageClients = $clients->where('column_id', $column->id);

            return [
                'title' => (string) $column->title,
                'count' => $stageClients->count(),
                'placement_total' => round(
                    (float) $stageClients->sum(
                        fn ($client) => (float) ($client->cost ?? 0)
                    ),
                    2
                ),
                'position' => (int) $column->position,
            ];
        });

        // Отдельно учитываем клиентов без этапа.
        $withoutColumn = $clients->filter(
            fn ($client) => empty($client->column_id)
        );

        if ($withoutColumn->isNotEmpty()) {
            $stages->push([
                'title' => 'Без этапа',
                'count' => $withoutColumn->count(),
                'placement_total' => round(
                    (float) $withoutColumn->sum(
                        fn ($client) => (float) ($client->cost ?? 0)
                    ),
                    2
                ),
                'position' => 999999,
            ]);
        }

        return response()->json([
            'summary' => [
                'clients_count' => $count,

                'placement_total' => $sum('cost'),

                'client_payment_total' => round($clientPaymentTotal, 2),
                'company_payment_total' => round($companyPaymentTotal, 2),

                'actual_client_paid' => round($actualClientPaid, 2),
                'actual_company_paid' => round($actualCompanyPaid, 2),
                'actual_paid_total' => round($actualPaidTotal, 2),

                'outstanding_total' => round(
                    max(0, $expectedTotal - $actualPaidTotal),
                    2
                ),

                'payment_statuses' => $paymentStatuses,
                'client_types' => $clientTypes,

                'contracts_signed' => $clients
                    ->where('contract_status', 'signed')
                    ->count(),

                'contracts_sent' => $clients
                    ->where('contract_status', 'sent')
                    ->count(),

                'acts_signed' => $clients
                    ->where('act_status', 'signed')
                    ->count(),

                'acts_sent' => $clients
                    ->where('act_status', 'sent')
                    ->count(),

                'stages' => $stages->values(),
            ],
        ]);
    }
}
