<?php

namespace App\Actions;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddMiner
{
	/**
	 * A new miner points hashrate at a pool, so it goes into the audit log like a change does.
	 * A row with no old value means the miner was added.
	 *
	 * @param  array<string, string>  $attributes  validated values only
	 */
	public function handle(User $user, array $attributes, ?string $ipAddress): Miner
	{
		return DB::transaction(function () use ($user, $attributes, $ipAddress) {
			$miner = $user->miners()->create($attributes);

			$miner->poolUrlChanges()->create([
				'user_id' => $user->id,
				'new_pool_url' => $miner->pool_url,
				'new_worker_name' => $miner->worker_name,
				'ip_address' => $ipAddress,
			]);

			return $miner;
		});
	}
}
