<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Http\Enums\TransactionType;
use Carbon\Carbon;

class TransactionControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_returns_paginated_transactions_with_summary()
    {
        // Create a user and wallet
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create(['user_id' => $user->id, 'balance' => 10000]);

        // Create some transactions
        Transaction::factory()->create([
            'wallet_id' => $wallet->id,
            'type' => TransactionType::CREDIT->value,
            'amount' => 5000,
            'reference' => 'credit-1',
            'created_at' => Carbon::now()->subDays(2),
        ]);

        Transaction::factory()->create([
            'wallet_id' => $wallet->id,
            'type' => TransactionType::DEBIT->value,
            'amount' => 2000,
            'reference' => 'debit-1',
            'created_at' => Carbon::now()->subDay(),
        ]);

        Transaction::factory()->create([
            'wallet_id' => $wallet->id,
            'type' => TransactionType::CREDIT->value,
            'amount' => 3000,
            'reference' => 'credit-2',
            'created_at' => Carbon::now(),
        ]);

        // Make GET request with query params
        $response = $this->getJson('/api/transactions?per_page=2&page=1');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => ['id', 'wallet_id', 'type', 'amount', 'reference', 'created_at', 'updated_at']
                     ],
                     'meta' => ['total', 'page', 'per_page'],
                     'summary' => ['total_in', 'total_out']
                 ]);

        $json = $response->json();

        // Check summary totals
        $this->assertEquals(8000, $json['summary']['total_in']); // 5000 + 3000
        $this->assertEquals(2000, $json['summary']['total_out']); // debit 2000

        // Check pagination meta
        $this->assertEquals(1, $json['meta']['page']);
        $this->assertEquals(2, $json['meta']['per_page']);
        $this->assertEquals(3, $json['meta']['total']);
    
    }

    /** @test */
    public function it_filters_transactions_by_type_and_search_query()
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->create(['user_id' => $user->id, 'balance' => 10000]);

        Transaction::factory()->create([
            'wallet_id' => $wallet->id,
            'type' => TransactionType::CREDIT->value,
            'amount' => 1000,
            'reference' => 'special-credit',
        ]);

        Transaction::factory()->create([
            'wallet_id' => $wallet->id,
            'type' => TransactionType::DEBIT->value,
            'amount' => 500,
            'reference' => 'normal-debit',
        ]);

        // Filter by type = CREDIT and reference contains 'special'
        $response = $this->getJson('/api/transactions?type=credit&q=special');

        $response->assertStatus(200);
        $json = $response->json();

        $this->assertCount(1, $json['data']);
        $this->assertEquals('special-credit', $json['data'][0]['reference']);
    }

}
