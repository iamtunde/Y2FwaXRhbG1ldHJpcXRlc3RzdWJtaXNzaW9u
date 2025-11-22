<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Http\Services\UserService;

class CreateUser extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $userService = new UserService();

        $user = $userService->createUserProfile([
            'name' => 'John Doe',
            'email' => 'john.doe@email.com',
        ]);
    }
}
