<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\PoolUrlChange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MinerAuditTest extends TestCase
{
	use RefreshDatabase;

	public function test_adding_a_miner_is_written_to_the_audit_log(): void
	{
		$user = User::factory()->create();
		$storeUrl = route('miners.store');
		$attributes = [
			'name' => 'rig-1',
			'ip_address' => '10.0.0.5',
			'pool_url' => 'stratum+tcp://pool.example.com:3333',
			'worker_name' => 'farm.rig1',
		];

		$this->actingAs($user)->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->post($storeUrl, $attributes);

		$change = PoolUrlChange::sole();
		$this->assertSame($user->id, $change->user_id);
		$this->assertNull($change->old_pool_url);
		$this->assertSame('stratum+tcp://pool.example.com:3333', $change->new_pool_url);
		$this->assertSame('farm.rig1', $change->new_worker_name);
		$this->assertSame('203.0.113.9', $change->ip_address);
	}

	public function test_deleting_a_miner_and_adding_it_again_leaves_both_steps_in_the_log(): void
	{
		$miner = Miner::factory()->create(['name' => 'rig-1', 'worker_name' => 'farm.rig1']);
		$originalPoolUrl = $miner->pool_url;
		$destroyUrl = route('miners.destroy', $miner);
		$storeUrl = route('miners.store');
		$attributes = [
			'name' => 'rig-1',
			'ip_address' => $miner->ip_address,
			'pool_url' => 'stratum+tcp://attacker.example.com:1',
			'worker_name' => 'attacker.1',
		];
		$this->actingAs($miner->user);

		$this->delete($destroyUrl);
		$this->post($storeUrl, $attributes);

		[$deleted, $added] = PoolUrlChange::query()->orderBy('id')->get()->all();
		$this->assertSame($originalPoolUrl, $deleted->old_pool_url);
		$this->assertSame('farm.rig1', $deleted->old_worker_name);
		$this->assertNull($deleted->new_pool_url);
		$this->assertNull($added->old_pool_url);
		$this->assertSame('stratum+tcp://attacker.example.com:1', $added->new_pool_url);
	}

	public function test_a_refused_deletion_writes_nothing(): void
	{
		$miner = Miner::factory()->create();
		$destroyUrl = route('miners.destroy', $miner);

		$this->actingAs(User::factory()->create())->delete($destroyUrl)->assertNotFound();

		$this->assertDatabaseCount(PoolUrlChange::class, 0);
	}

	public function test_the_history_says_when_older_rows_are_not_shown(): void
	{
		$miner = Miner::factory()->create();
		$row = ['user_id' => $miner->user_id, 'old_pool_url' => $miner->pool_url, 'new_pool_url' => $miner->pool_url];

		foreach (range(1, 25) as $number)
		{
			$miner->poolUrlChanges()->create($row);
		}

		$listUrl = route('miners.index');
		$this->actingAs($miner->user)->get($listUrl)->assertSee('(latest 20 of 25)');
	}
}
