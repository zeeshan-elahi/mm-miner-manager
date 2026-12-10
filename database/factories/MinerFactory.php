<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MinerFactory extends Factory
{
	public function definition(): array
	{
		$userFactory = User::factory();
		$name = fake()->unique()->bothify('rig-###');
		$ipAddress = fake()->localIpv4();
		$workerName = fake()->bothify('worker.##');

		return [
			'user_id' => $userFactory,
			'name' => $name,
			'ip_address' => $ipAddress,
			'pool_url' => 'stratum+tcp://pool.example.com:3333',
			'worker_name' => $workerName,
		];
	}
}
