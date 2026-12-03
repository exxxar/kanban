<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\Client;
use Illuminate\Http\Request;

class BoardClientFinanceController extends Controller
{
    /**
     * Финансовая карточка клиента.
     */
    public function show(Request $request, string $uuid, int $client)
    {


        // Получаем доску
        $board = $request->attributes->get('board');

        if (!$board) {
            $board = Board::where('uuid', $uuid)->firstOrFail();
        }

        // Ищем клиента только среди задач этой доски
        $clientModel = Client::query()
            ->with('task')
            ->whereKey($client)
            ->whereHas('task', function ($query) use ($board) {
                $query->where('board_id', $board->id);
            })
            ->firstOrFail();


        $cost = (float) ($clientModel->cost ?? 0);
        $clientPayment = (float) ($clientModel->client_payment_amount ?? 0);
        $companyPayment = (float) ($clientModel->company_payment_amount ?? 0);

        return response()->json([
            'client' => [
                'id' => $clientModel->id,
                'company_name' => $clientModel->company_name,
                'contact_person' => $clientModel->contact_person,
                'phone' => $clientModel->phone,
            ],

            'finance' => [
                'cost' => $cost,

                'client_payment_amount' => $clientPayment,
                'company_payment_amount' => $companyPayment,

                'payment_status' => $clientModel->payment_status,
                'contract_status' => $clientModel->contract_status,
                'act_status' => $clientModel->act_status,
            ],

            'currency' => 'RUB',
        ]);
    }
}
