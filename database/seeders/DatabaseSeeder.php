<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::whereIn('email', ['admin@suivibacs.local', 'chocolatte@suivibacs.local'])->delete();

        User::updateOrCreate(
            ['email' => 'bacsadmin@glaceroyale.com'],
            [
                'name' => 'Glace Royale Admin',
                'role' => 'admin',
                'password' => Hash::make('Bacs@2026!Glace'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'chocolatte@glaceroyale.com'],
            [
                'name' => 'Choco-Latte',
                'role' => 'client',
                'password' => Hash::make('Choco@2026!Bacs'),
            ]
        );
    }
}
