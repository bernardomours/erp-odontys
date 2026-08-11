<?php

namespace Database\Factories;

use App\Models\Clinic;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Clinic>
 */
class ClinicFactory extends Factory
{
    protected $model = Clinic::class;

    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name) . '-' . fake()->unique()->numberBetween(1, 99999),
            'tax_id' => fake()->unique()->numerify('##############'),
            'signature_status' => 'active',
            'expires_at' => null,
            'zip_code' => '01001000',
            'street' => fake()->streetName(),
            'neighborhood' => 'Centro',
            'number' => (string) fake()->numberBetween(1, 2000),
            'city' => fake()->city(),
            'state' => 'SP',
            'has_scheduling' => true,
            'has_financial' => true,
        ];
    }

    public function blocked(): static
    {
        return $this->state(fn () => ['signature_status' => 'blocked']);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subDay()]);
    }

    public function withoutFinancial(): static
    {
        return $this->state(fn () => ['has_financial' => false]);
    }
}
