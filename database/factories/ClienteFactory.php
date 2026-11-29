<?php

namespace Database\Factories;

use App\Infrastructure\Persistence\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cliente> */
class ClienteFactory extends Factory
{
    protected $model = Cliente::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'doc_type' => 'DNI',
            'doc_number' => fake()->unique()->numerify('########'),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'kyc_status' => 'verified',
            'kyc_risk_level' => 'low',
        ];
    }

    /**
     * A customer awaiting KYC verification, as created by onboarding.
     */
    public function pending(): static
    {
        return $this->state(fn (): array => ['kyc_status' => 'pending']);
    }

    /**
     * A company (persona jurídica) customer identified by NIT.
     */
    public function empresa(): static
    {
        return $this->state(fn (): array => [
            'name' => fake()->company(),
            'customer_type' => 'company',
            'doc_type' => 'NIT',
            'doc_number' => fake()->unique()->numerify('#########'),
        ]);
    }
}
