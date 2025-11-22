<?php

namespace App\Http\Controllers;

use App\Http\Services\TransactionService;
use App\Http\Requests\TransactionRequest;
use App\Http\Enums\TransactionType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(private TransactionService $transactionService) {}


    public function fundOrChargeWallet(TransactionRequest $request)
    {
        try {
            $requestBody = $request->validated();
            $transactionType = TransactionType::from($requestBody['type']);
    
            $transaction = match ($transactionType) {
                TransactionType::CREDIT => $this->transactionService->creditWallet($requestBody),
                TransactionType::DEBIT => $this->transactionService->debitWallet($requestBody),
                default => throw new \InvalidArgumentException('Invalid transaction type')
            };

            return response()->json($transaction, 200);
        } catch (\HttpException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getCode());

        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getCode());

        } 
    }

    public function handleTransactionDuplicate($existingTransaction, Request $request)
    {
        return response()->json($existingTransaction, 200);
    }

    public function getTransactions(Request $request)
    {
        $payload = $request->query();

        $transactions = $this->transactionService->getAllTransactions($payload);

        return response()->json($transactions, 200);
    }
}
