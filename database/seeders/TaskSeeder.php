<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create a test user if it doesn't exist
        $user = \App\Models\User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => \Illuminate\Support\Facades\Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // Create sample tasks for the test user
        \App\Models\Task::factory(15)->create([
            'user_id' => $user->id,
        ]);

        // Create some specific high-priority tasks
        \App\Models\Task::factory(3)->highPriority()->create([
            'user_id' => $user->id,
        ]);

        // Create some completed tasks
        \App\Models\Task::factory(5)->completed()->create([
            'user_id' => $user->id,
        ]);
    }
}
