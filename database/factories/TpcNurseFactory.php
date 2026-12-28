<?php

namespace Database\Factories;

use App\Models\TpcNurse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TpcNurse>
 */
class TpcNurseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tpc_no' => fake()->unique()->numerify('T8###'),
            'name' => 'Ana Cruz '.fake()->unique()->numberBetween(1, 99999),
            'passport_no' => fake()->unique()->regexify('P[0-9]{7}[A-Z]'),
            'nationality' => 'Filipina',
            'gender' => 'Perempuan',
            'birth_date' => '1992-03-10',
            'mailing_address' => 'Asrama Jururawat, Jalan Damai 1, 50450 Kuala Lumpur',
            'phone' => '012-3000000',
            'email' => 'ana.cruz@contoh.test',
            'first_certified_on' => '2026-12-15',
        ];
    }
}
