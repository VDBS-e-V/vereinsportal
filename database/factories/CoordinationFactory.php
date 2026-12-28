<?php

namespace Database\Factories;

use App\Modules\Partners\Models\Coordination;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coordination>
 */
class CoordinationFactory extends Factory
{
    protected $model = Coordination::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $city = fake()->unique()->city();

        return ['name' => 'Koordination '.$city, 'email' => 'koordination-'.str($city)->slug().'@vdb.schule'];
    }
}
