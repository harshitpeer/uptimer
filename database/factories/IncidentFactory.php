<?php

namespace Database\Factories;

use App\Enums\Impact;
use App\Models\Incident;
use App\Models\Monitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'monitor_id' => Monitor::factory(),
            'title' => 'Service is unavailable',
            'impact' => Impact::Down,
            'cause' => 'HTTP 503 response',
            'summary' => 'Checks are failing.',
            'started_at' => now(),
            'alerted_at' => now(),
        ];
    }
}
