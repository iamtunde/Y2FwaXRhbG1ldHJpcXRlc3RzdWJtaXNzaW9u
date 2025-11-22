<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Http\Services\TransactionService;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Transaction;
use App\Models\TransactionIdempotency;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Http\Enums\TransactionType;

class TransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected TransactionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TransactionService();
    }

    /** @test */
    public function it_can_credit_a_wallet_and_create_transaction()
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 100000
        ]);

        $payload = [
            'wallet_id' => $wallet->id,
            'amount' => 500,
            'reference' => 'TRX-'.\Str::random(10),
            'idempotency_key' => \Str::uuid()->toString(),
        ];

        $walletBalance = 100500;

        $result = $this->service->creditWallet($payload);

        $this->assertInstanceOf(Transaction::class, $result->transaction);
        $this->assertEquals($walletBalance, $result->wallet_balance);
    }

    /** @test */
    public function it_throws_exception_if_wallet_balance_insufficient()
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 500,
        ]);

        $payload = [
            'wallet_id' => $wallet->id,
            'amount' => 600, // more than balance
            'reference' => 'TRX-'.\Str::random(10),
            'idempotency_key' => \Str::uuid()->toString(),
        ];

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Insufficient wallet balance.');

        $this->service->debitWallet($payload);
    }

    /** @test */
    public function it_prevents_duplicate_transactions_with_same_idempotency_key()
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 1000,
        ]);

        $payload = [
            'wallet_id' => $wallet->id,
            'amount' => 500,
            'reference' => 'TRX-'.\Str::random(10),
            'idempotency_key' => \Str::uuid()->toString(),
        ];

        // First transaction succeeds
        $first = $this->service->creditWallet($payload);

        // Attempt to process the same transaction again
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->expectExceptionMessage('Transaction reference is not unique.');

        $this->service->creditWallet($payload);
    }
}
