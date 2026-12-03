<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClientFinanceController extends Controller
{
    private function clientForBoard(string $uuid, int $clientId): Client
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();
        return Client::query()->whereKey($clientId)
            ->whereHas('task', fn ($q) => $q->where('board_id', $board->id)->where('type', 2))
            ->firstOrFail();
    }

    public function index(string $uuid, int $clientId): JsonResponse
    {
        $client = $this->clientForBoard($uuid, $clientId);
        $payments = DB::table('client_payments')->where('client_id', $client->id)->orderByDesc('paid_at')->orderByDesc('id')->get();
        $invoices = DB::table('client_invoices')->where('client_id', $client->id)->orderByDesc('issue_date')->orderByDesc('id')->get()
            ->map(function ($invoice) {
                $invoice->items = json_decode($invoice->items, true) ?: [];
                return $invoice;
            });

        $clientPaid = (float) $payments->where('payer', 'client')->sum('amount');
        $companyPaid = (float) $payments->where('payer', 'company')->sum('amount');

        return response()->json([
            'summary' => [
                'client_paid' => round($clientPaid, 2),
                'company_paid' => round($companyPaid, 2),
                'total_paid' => round($clientPaid + $companyPaid, 2),
            ],
            'payments' => $payments,
            'invoices' => $invoices,
        ]);
    }

    public function storePayment(Request $request, string $uuid, int $clientId): JsonResponse
    {
        $client = $this->clientForBoard($uuid, $clientId);
        $data = $request->validate([
            'payer' => ['required', 'in:client,company'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'paid_at' => ['required', 'date'],
            'method' => ['required', 'in:bank_transfer,cash,card,other'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $data['client_id'] = $client->id;
        $data['created_by'] = $request->user()?->id;
        $data['created_at'] = now();
        $data['updated_at'] = now();
        $id = DB::table('client_payments')->insertGetId($data);

        // Статус оплаты синхронизируется с суммой фактических платежей,
        // если в карточке задан план обеих сторон.
        $expected = (float) ($client->client_payment_amount ?? 0) + (float) ($client->company_payment_amount ?? 0);
        if ($expected > 0) {
            $paid = (float) DB::table('client_payments')->where('client_id', $client->id)->sum('amount');
            $client->payment_status = $paid <= 0 ? 'unpaid' : ($paid + 0.001 >= $expected ? 'paid' : 'partial');
            $client->save();
        }

        return response()->json(['message' => 'Платёж сохранён', 'payment' => DB::table('client_payments')->where('id', $id)->first()], 201);
    }

    public function storeInvoice(Request $request, string $uuid, int $clientId): JsonResponse
    {
        $client = $this->clientForBoard($uuid, $clientId);
        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_inn' => ['nullable', 'string', 'max:32'],
            'recipient_address' => ['nullable', 'string', 'max:2000'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $items = collect($data['items'])->map(function ($item) {
            $quantity = (float) $item['quantity'];
            $price = (float) $item['unit_price'];
            return [
                'description' => $item['description'],
                'quantity' => $quantity,
                'unit_price' => round($price, 2),
                'total' => round($quantity * $price, 2),
            ];
        })->values();
        $subtotal = round((float) $items->sum('total'), 2);
        $taxRate = (float) ($data['tax_rate'] ?? 0);
        $taxAmount = round($subtotal * $taxRate / 100, 2);
        $total = round($subtotal + $taxAmount, 2);

        $invoice = DB::transaction(function () use ($data, $items, $subtotal, $taxRate, $taxAmount, $total, $client, $request) {
            $invoiceId = DB::table('client_invoices')->insertGetId([
                'client_id' => $client->id,
                'created_by' => $request->user()?->id,
                'number' => 'TMP-' . uniqid(),
                'recipient_name' => $data['recipient_name'],
                'recipient_inn' => $data['recipient_inn'] ?? null,
                'recipient_address' => $data['recipient_address'] ?? null,
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'] ?? null,
                'items' => json_encode($items, JSON_UNESCAPED_UNICODE),
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'currency' => 'RUB',
                'status' => 'issued',
                'notes' => $data['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $number = 'СЧ-' . now()->format('Y') . '-' . str_pad((string) $invoiceId, 6, '0', STR_PAD_LEFT);
            DB::table('client_invoices')->where('id', $invoiceId)->update(['number' => $number, 'updated_at' => now()]);
            $invoice = DB::table('client_invoices')->where('id', $invoiceId)->first();
            $invoice->items = $items->all();
            return $invoice;
        });

        return response()->json(['message' => 'Счёт создан', 'invoice' => $invoice], 201);
    }
}
