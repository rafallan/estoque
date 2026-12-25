<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'user_name' => fake()->name(),
            'user_email' => fake()->safeEmail(),
            'request_id' => (string) Str::uuid(),
            'method' => 'GET',
            'route_name' => 'dashboard',
            'path' => '/dashboard',
            'route_parameters' => [],
            'request_data' => null,
            'status_code' => 200,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'duration_ms' => fake()->numberBetween(1, 500),
            'occurred_at' => now(),
        ];
    }
}
