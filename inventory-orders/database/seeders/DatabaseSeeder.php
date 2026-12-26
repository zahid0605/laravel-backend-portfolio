<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo seeding is local/testing only.');
        }
        $email = 'demo@example.test';
        if (!User::where('email', $email)->exists()) {
            $password = Str::random(24);
            User::create(['name' => 'Demo User', 'email' => $email, 'password' => $password]);
            $this->command->info("Local demo login: {$email} / {$password}");
        } else {
            $this->command->info('Demo user already exists.');
        }
    }
}
