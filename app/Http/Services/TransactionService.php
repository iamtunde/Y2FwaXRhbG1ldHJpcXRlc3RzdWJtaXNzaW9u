<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Models\TransactionIdempotency;
use App\Http\Enums\TransactionType;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Carbon\Carbon;

class TransactionService
{
    private function confirmTransactionIsUnique($payload)
    {
        $transaction = Transaction::where($payload)->first();

        if ($transaction) {
            throw new \Exception('Transaction reference is not unique.', 400);
        }

        return null;
    }

    private function getWallet($walletId): object | null
    {
        $wallet = Wallet::find($walletId);

        if (!$wallet) {
            throw new \Exception('Wallet not found.', 404);
        }

        return $wallet;
    }

    public function creditWallet($payload): object
    {
        $wallet = $this->getWallet($payload['wallet_id']);
        $this->confirmTransactionIsUnique(['reference' => $payload['reference']]);

        return DB::transaction(function () use ($payload, $wallet) {

            $transaction = Transaction::create([
                'wallet_id' => $payload['wallet_id'],
                'type' => TransactionType::CREDIT->value,
                'amount' => $payload['amount'],
                'reference' => $payload['reference'],
            ]);

            TransactionIdempotency::create([
                'transaction_id' => $transaction->id,
                'key' => $payload['idempotency_key']
            ]);

            // Credit the wallet
            $wallet->increment('balance', $payload['amount']);

            // Refresh the wallet balance value
            $wallet->refresh();

            return (object)['transaction' => $transaction, 'wallet_balance' => $wallet->balance];
        });
    }

    public function debitWallet($payload): object
    {
        $this->confirmTransactionIsUnique(['reference' => $payload['reference']]);

        $wallet = $this->getWallet($payload['wallet_id']);

        return DB::transaction(function () use ($payload, $wallet) {

            $charge = Wallet::where('id', $wallet->id)
                ->where('balance', '>=', $payload['amount'])
                ->decrement('balance', $payload['amount']);

            if ($charge === 0) {
                throw new \Exception('Insufficient wallet balance.', 400);
            }

            // Refresh the wallet balance value
            $wallet->refresh();

            $transaction = Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => TransactionType::DEBIT->value,
                'amount' => $payload['amount'],
                'reference' => $payload['reference'],
            ]);

            TransactionIdempotency::create([
                'transaction_id' => $transaction->id,
                'key' => $payload['idempotency_key']
            ]);

            return (object)['transaction' => $transaction, 'wallet_balance' => $wallet->balance];
        });
    }

    public function confirmIdempotency($idempotencyKey): object | null
    {
        $idempotency = TransactionIdempotency::where('key', $idempotencyKey)->first();

        if(!$idempotency) {
            return null;
        }

        // Retrieve transaction by transaction id
        return Transaction::where('id', $idempotency->transaction_id)->first();
    }

    public function getAllTransactions($payload): object
    {
        $page = $payload['page'] ?? 1;
        $perPage = $payload['per_page'] ?? 10;
        $searchQuery = $payload['q'] ?? null;
        $type = $payload['type'] ?? null;
        $from = isset($payload['from']) ? Carbon::createFromFormat('Y-m-d', $payload['from'])->startOfDay() : null;
        $to = isset($payload['to']) ? Carbon::createFromFormat('Y-m-d', $payload['to'])->endOfDay() : null;
    
        $query = Transaction::query();

        if($type) {
            $query->where('type', $type);
        }

        if($searchQuery) {
            $query->where(function($q) use($searchQuery) {
                $q->where('reference', 'LIKE', "%{$searchQuery}%");
            });
        }

        if($from && $to) {
            $query->whereBetween('created_at', [$from, $to]);
        }

        $query->orderBy('created_at', 'desc');

        $totalIn = (clone $query)->where('type', 'credit')->sum('amount');
        $totalOut = (clone $query)->where('type', 'debit')->sum('amount');

        $pagination = $query->paginate($perPage, ['*'], 'page', $page);

        return (object)[
            'data' => $pagination->items(),
            'meta' => [
                'total' => $pagination->total(),
                'page' => $pagination->currentPage(),
                'per_page' => $pagination->perPage(),
            ],
            'summary' => [
                'total_in' => number_format($totalIn, 2),
                'total_out' => number_format($totalOut, 2)
            ]
            ];
    }
}
