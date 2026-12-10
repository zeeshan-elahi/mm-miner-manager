<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'old_pool_url', 'new_pool_url', 'old_worker_name', 'new_worker_name', 'ip_address'])]
class PoolUrlChange extends Model
{
	public const UPDATED_AT = null;

	public function miner(): BelongsTo
	{
		return $this->belongsTo(Miner::class)->withTrashed();
	}
}
