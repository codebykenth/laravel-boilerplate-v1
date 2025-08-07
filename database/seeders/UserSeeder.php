<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $total = 10000;
        $chunk = 1000;

        for ($i = 0; $i < $total / $chunk; $i++) {
            User::factory()->count($chunk)->create();
        }
    }
}