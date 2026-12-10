<?php

namespace App\Models;

use Database\Factories\MinerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

// user_id is deliberately not fillable: ownership is only set through the user's relationship.
#[Fillable(['name', 'ip_address', 'pool_url', 'worker_name'])]
class Miner extends Model
{
	/** @use HasFactory<MinerFactory> */
	use HasFactory;

	// Deleting hides the miner and keeps its pool history for the audit log.
	use SoftDeletes;

	// Addresses carry a random public_id, so they do not show how many miners exist. The integer id stays internal.
	use HasUuids;

	public function uniqueIds(): array
	{
		return ['public_id'];
	}

	// Laravel's own UUIDs start with the current time, which would show when a miner was added.
	public function newUniqueId(): string
	{
		return (string) Str::uuid();
	}

	public function getRouteKeyName(): string
	{
		return 'public_id';
	}

	public function user(): BelongsTo
	{
		return $this->belongsTo(User::class);
	}

	public function poolUrlChanges(): HasMany
	{
		return $this->hasMany(PoolUrlChange::class);
	}
}
