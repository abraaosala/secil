<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Infrastructure\Persistence\Eloquent\Porto;
use Illuminate\Database\Eloquent\Factories\Factory;

final class PortoFactory extends Factory
{
    protected $model = Porto::class;

    public function definition(): array
    {
        return [
            'codigo_un_locode' => $this->faker->unique()->regexify('[A-Z]{2}[A-Z0-9]{3}'),
            'nome' => $this->faker->unique()->city().' Port',
            'cidade' => $this->faker->unique()->city(),
            'provincia' => $this->faker->optional()->state(),
            'latitude' => $this->faker->optional()->latitude(-18, -5),
            'longitude' => $this->faker->optional()->longitude(10, 25),
            'terminal_passageiros' => $this->faker->boolean(80),
            'terminal_carga' => $this->faker->boolean(90),
            'ativo' => true,
        ];
    }

    public function inativo(): static
    {
        return $this->state(fn (array $attributes) => [
            'ativo' => false,
        ]);
    }

    public function semTerminalPassageiros(): static
    {
        return $this->state(fn (array $attributes) => [
            'terminal_passageiros' => false,
        ]);
    }

    public function apenasCarga(): static
    {
        return $this->state(fn (array $attributes) => [
            'terminal_passageiros' => false,
            'terminal_carga' => true,
        ]);
    }
}
