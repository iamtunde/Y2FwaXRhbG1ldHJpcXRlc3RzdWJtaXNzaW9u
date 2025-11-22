<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Http\Enums\TransactionType;

class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'wallet_id' => Wallet::factory(),
            'type' => fake()->randomElement([TransactionType::CREDIT->value, TransactionType::DEBIT->value]),
            'amount' => fake()->randomFloat(2, 10, 5000),
            'reference' => fake()->unique()->numerify('TRX-############'),
        ];
    }
}
