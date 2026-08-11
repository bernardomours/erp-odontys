<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'name' => fake()->name(),
            'cpf_cnpj' => fake()->unique()->numerify('###.###.###-##'),
            'birth_date' => fake()->dateTimeBetween('-70 years', '-18 years'),
            'phone' => fake()->numerify('(##) #####-####'),
            'email' => fake()->unique()->safeEmail(),
            // Endereço é NOT NULL na tabela — o cadastro real também exige.
            'zip_code' => '01001000',
            'street' => fake()->streetName(),
            'neighborhood' => 'Centro',
            'number' => (string) fake()->numberBetween(1, 2000),
            'city' => fake()->city(),
            'state' => 'SP',
            'is_active' => true,
        ];
    }

    /** Menor de idade: exige responsável legal no cadastro. */
    public function minor(int $age = 10): static
    {
        return $this->state(fn () => [
            'birth_date' => now()->subYears($age),
            'guardian_name' => fake()->name(),
            'guardian_cpf' => fake()->numerify('###.###.###-##'),
            'guardian_phone' => fake()->numerify('(##) #####-####'),
            'phone' => null,
            'email' => null,
        ]);
    }
}
