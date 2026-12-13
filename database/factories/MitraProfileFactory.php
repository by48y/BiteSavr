<?php

namespace Database\Factories;

use App\Models\MitraProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MitraProfile>
 */
class MitraProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama_usaha' => fake()->unique()->company(),
            'alamat' => fake()->address(),
            'koordinat' => '0.5071,101.4478',
            'status_verifikasi' => 'verified',
        ];
    }
}
