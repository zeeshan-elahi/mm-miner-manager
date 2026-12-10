<?php

namespace App\Actions;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateMiner
{
	// These decide where the hashrate and the payout go, so every change to them is logged.
	private const AUDITED_FIELDS = ['pool_url', 'worker_name'];

	/**
	 * Update the miner and write the audit row in one transaction.
	 * The row lock keeps the logged old values correct when two requests arrive together.
	 * Returns false when nothing changed.
	 *
	 * @param  array<string, string>  $attributes  validated values only
	 */
	public function handle(Miner $miner, User $user, array $attributes, ?string $ipAddress): bool
	{
		return DB::transaction(function () use ($miner, $user, $attributes, $ipAddress) {
			$columns = ['id', 'name', 'ip_address', 'pool_url', 'worker_name'];
			$lockedMiner = Miner::query()->lockForUpdate()->findOrFail($miner->id, $columns);
			$oldPoolUrl = $lockedMiner->pool_url;
			$oldWorkerName = $lockedMiner->worker_name;

			$lockedMiner->fill($attributes);

			if (! $lockedMiner->isDirty())
			{
				return false;
			}

			$needsAudit = $lockedMiner->isDirty(self::AUDITED_FIELDS);
			$lockedMiner->save();

			if ($needsAudit)
			{
				$lockedMiner->poolUrlChanges()->create([
					'user_id' => $user->id,
					'old_pool_url' => $oldPoolUrl,
					'new_pool_url' => $lockedMiner->pool_url,
					'old_worker_name' => $oldWorkerName,
					'new_worker_name' => $lockedMiner->worker_name,
					'ip_address' => $ipAddress,
				]);
			}

			return true;
		});
	}
}
