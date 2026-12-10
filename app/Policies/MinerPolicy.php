<?php

namespace App\Policies;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MinerPolicy
{
	public function update(User $user, Miner $miner): Response
	{
		return $this->ownedBy($user, $miner);
	}

	public function delete(User $user, Miner $miner): Response
	{
		return $this->ownedBy($user, $miner);
	}

	// 404 rather than 403, so another user's miner ids cannot be discovered.
	private function ownedBy(User $user, Miner $miner): Response
	{
		if ($user->id !== $miner->user_id)
		{
			return Response::denyAsNotFound();
		}

		return Response::allow();
	}
}
