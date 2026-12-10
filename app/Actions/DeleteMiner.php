<?php

namespace App\Actions;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteMiner
{
	/**
	 * Without this row, deleting a miner and adding it again would move its hashrate with no trace.
	 * A row with no new value means the miner was deleted.
	 * The row lock stops two requests from logging the same deletion twice.
	 */
	public function handle(Miner $miner, User $user, ?string $ipAddress): void
	{
		DB::transaction(function () use ($miner, $user, $ipAddress) {
			$columns = ['id', 'pool_url', 'worker_name'];
			$lockedMiner = Miner::query()->lockForUpdate()->findOrFail($miner->id, $columns);

			$lockedMiner->poolUrlChanges()->create([
				'user_id' => $user->id,
				'old_pool_url' => $lockedMiner->pool_url,
				'old_worker_name' => $lockedMiner->worker_name,
				'ip_address' => $ipAddress,
			]);

			$lockedMiner->delete();
		});
	}
}
