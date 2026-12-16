<?php

namespace Database\Seeders;

use App\Models\RatePlan;
use App\Models\Seat;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class HimpilSeeder extends Seeder
{
    public function run(): void
    {
        // CHANGE THIS PASSWORD before using the system for real
        User::forceCreate(['name' => 'Owner', 'email' => 'owner@himpil.test', 'password' => Hash::make('change-me-now'), 'role' => 'admin']);
        User::forceCreate(['name' => 'Staff', 'email' => 'staff@himpil.test', 'password' => Hash::make('change-me-now'), 'role' => 'staff']);

        RatePlan::create(['type' => 'seat', 'packages' => [1 => 50, 2 => 90, 4 => 150, 6 => 200], 'pro_rata_per_hour' => 50, 'overtime_per_hour' => 50]);
        // SAMPLE room rates: replace with the owner's real numbers
        RatePlan::create(['type' => 'private', 'packages' => [1 => 150, 2 => 280, 4 => 500], 'pro_rata_per_hour' => 150, 'overtime_per_hour' => 150]);
        RatePlan::create(['type' => 'meeting', 'packages' => [1 => 200, 2 => 380, 4 => 700], 'pro_rata_per_hour' => 200, 'overtime_per_hour' => 200]);

        foreach (range(1, 20) as $n) {
            Seat::create(['name' => "Seat $n", 'type' => 'seat']);
        }
        Seat::create(['name' => 'Private room 1', 'type' => 'private']);
        Seat::create(['name' => 'Private room 2', 'type' => 'private']);
        Seat::create(['name' => 'Meeting room', 'type' => 'meeting']);
    }
}