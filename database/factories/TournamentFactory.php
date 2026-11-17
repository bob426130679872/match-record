<?php

namespace Database\Factories;

use App\Enums\TournamentCategory;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tournament>
 */
class TournamentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->randomElement(['大專盃桌球錦標賽', '全國桌球公開賽', '系際盃桌球賽', '球館月賽', '社團交流賽']),
            'starts_on' => fake()->dateTimeBetween('-2 years', 'now')->format('Y-m-d'),
            'ends_on' => null,
            'venue' => fake()->optional()->randomElement(['台大綜合體育館', '新莊體育館', '大安運動中心']),
            'category' => fake()->randomElement(TournamentCategory::cases()),
            'result_label' => fake()->optional()->randomElement(['冠軍', '亞軍', '八強', '十六強', '小組賽止步']),
            'summary' => null,
            'is_public' => true,
        ];
    }

    public function private(): static
    {
        return $this->state(fn () => ['is_public' => false]);
    }
}
