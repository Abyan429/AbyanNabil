<?php

namespace Database\Factories;

use App\Models\VisitorPurpose;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<VisitorPurpose> */
class VisitorPurposeFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Pertemuan Bisnis',
            'Keperluan Administrasi',
            'Kunjungan Keluarga atau Teman',
            'Keperluan Kerja Sama',
            'Keperluan Lainnya',
        ]);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
