<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Http\Services\TransactionService;

class ConfirmTransactionIdempotency
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $idempotencyKey = $request->only(['idempotency_key']);

        // Confirm transaction idempotency
        $existingTransaction = (new TransactionService())->confirmIdempotency($idempotencyKey);

        if($existingTransaction) {
            // Safely call the handle duplicate controller
            return app()->call('App\Http\Controllers\TransactionController@handleTransactionDuplicate', ['existingTransaction' => $existingTransaction, 'request' => $request]);
        }
        
        return $next($request);
    }
}
