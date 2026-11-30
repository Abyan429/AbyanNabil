<?php

namespace Database\Factories;

use App\Models\Visitor;
use App\Models\VisitorPass;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<VisitorPass> */
class VisitorPassFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $token = Str::random(64);

        return [
            'visitor_id' => Visitor::factory(),
            'token' => $token,
            'token_hash' => hash('sha256', $token),
            'issued_at' => now(),
            'expires_at' => now()->addHours(12),
        ];
    }
}
