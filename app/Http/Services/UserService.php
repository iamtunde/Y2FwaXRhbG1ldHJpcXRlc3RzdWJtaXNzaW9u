<?php

namespace App\Http\Services;
use Illuminate\Support\Facades\DB;
use App\Models\Wallet;
use App\Models\User;

class UserService {
    public function createUserProfile($payload): User
    {
        return DB::transaction(function () use ($payload) {
            $user = User::create([
                'name' => $payload['name'],
                'email' => $payload['email']
            ]);

            $wallet = Wallet::create([
                'user_id' => $user->id,
                'balance' => $payload['balance'] ?? 100000.00,
            ]);

            $user->setRelation('wallet', $wallet);

            return $user;
        });
    }
}