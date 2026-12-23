<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Member>
 */
class MemberFactory extends Factory
{
    public function definition(): array
    {
        static $sequence = 0;

        return [
            'code' => sprintf('MBR-%03d', ++$sequence).strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '08'.fake()->numerify('##########'),
            'address' => fake()->address(),
        ];
    }
}
