<?php

namespace Database\Factories;

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Monitor>
 */
class MonitorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->words(2, true),
            'url' => 'https://'.fake()->domainName().'/health',
            'group_name' => 'Core API',
            'channels' => ['email'],
        ];
    }

    public function up(): static
    {
        return $this->state(['status' => MonitorStatus::Up]);
    }
}
