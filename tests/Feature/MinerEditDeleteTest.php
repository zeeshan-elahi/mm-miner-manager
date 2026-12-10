<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\PoolUrlChange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MinerEditDeleteTest extends TestCase
{
	use RefreshDatabase;

	public function test_an_owner_can_edit_the_details_but_not_the_pool_url_or_owner(): void
	{
		$miner = Miner::factory()->create();
		$ownerId = $miner->user_id;
		$originalPoolUrl = $miner->pool_url;
		$otherUser = User::factory()->create();
		$updateUrl = route('miners.update', $miner);
		$attributes = [
			'name' => 'renamed',
			'ip_address' => '10.9.9.9',
			'worker_name' => 'worker.new',
			'pool_url' => 'stratum+tcp://attacker.example.com:1',
			'user_id' => $otherUser->id,
		];

		$this->actingAs($miner->user)->put($updateUrl, $attributes)->assertSessionHasNoErrors();

		$miner->refresh();
		$this->assertSame('renamed', $miner->name);
		$this->assertSame('10.9.9.9', $miner->ip_address);
		$this->assertSame($originalPoolUrl, $miner->pool_url);
		$this->assertSame($ownerId, $miner->user_id);
		$change = PoolUrlChange::sole();
		$this->assertSame($originalPoolUrl, $change->new_pool_url);
		$this->assertSame('worker.new', $change->new_worker_name);
	}

	public function test_a_worker_name_change_is_written_to_the_audit_log(): void
	{
		$miner = Miner::factory()->create(['worker_name' => 'farm.old']);
		$updateUrl = route('miners.update', $miner);
		$attributes = ['name' => $miner->name, 'ip_address' => $miner->ip_address, 'worker_name' => 'farm.new'];

		$this->actingAs($miner->user)
			->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
			->put($updateUrl, $attributes);

		$change = PoolUrlChange::sole();
		$this->assertSame($miner->user_id, $change->user_id);
		$this->assertSame('farm.old', $change->old_worker_name);
		$this->assertSame('farm.new', $change->new_worker_name);
		$this->assertSame($miner->pool_url, $change->old_pool_url);
		$this->assertSame('203.0.113.9', $change->ip_address);
	}

	public function test_renaming_a_miner_writes_no_audit_row(): void
	{
		$miner = Miner::factory()->create();
		$updateUrl = route('miners.update', $miner);
		$attributes = ['name' => 'renamed', 'ip_address' => $miner->ip_address, 'worker_name' => $miner->worker_name];

		$this->actingAs($miner->user)->put($updateUrl, $attributes)->assertSessionHasNoErrors();

		$this->assertDatabaseCount(PoolUrlChange::class, 0);
	}

	public function test_invalid_details_are_rejected(): void
	{
		$miner = Miner::factory()->create();
		$originalName = $miner->name;
		$updateUrl = route('miners.update', $miner);
		$editUrl = route('miners.edit', $miner);

		$response = $this->actingAs($miner->user)->put($updateUrl, ['name' => '', 'ip_address' => 'nope', 'worker_name' => 'a b']);

		$response->assertRedirect($editUrl);
		$response->assertSessionHasErrors(['name', 'ip_address', 'worker_name']);
		$miner->refresh();
		$this->assertSame($originalName, $miner->name);
	}

	public function test_a_user_cannot_edit_or_delete_another_users_miner(): void
	{
		$miner = Miner::factory()->create();
		$originalName = $miner->name;
		$this->actingAs(User::factory()->create());
		$editUrl = route('miners.edit', $miner);
		$updateUrl = route('miners.update', $miner);
		$confirmUrl = route('miners.delete', $miner);
		$destroyUrl = route('miners.destroy', $miner);

		$this->get($editUrl)->assertNotFound();
		$this->put($updateUrl, ['name' => 'stolen', 'ip_address' => '10.0.0.1', 'worker_name' => 'w'])->assertNotFound();
		$this->get($confirmUrl)->assertNotFound();
		$this->delete($destroyUrl)->assertNotFound();

		$miner->refresh();
		$this->assertSame($originalName, $miner->name);
		$this->assertNotSoftDeleted($miner);
	}

	public function test_deleting_hides_the_miner_and_keeps_its_audit_history(): void
	{
		$miner = Miner::factory()->create(['name' => 'old-rig']);
		$poolUrlEndpoint = route('miners.pool-url.update', $miner);
		$destroyUrl = route('miners.destroy', $miner);
		$this->actingAs($miner->user);
		$this->patch($poolUrlEndpoint, ['pool_url' => 'stratum+tcp://new.example.com:3333']);

		$this->delete($destroyUrl)->assertRedirect('/miners');

		$this->assertSoftDeleted($miner);
		// The pool change and the deletion, both still readable through the hidden miner.
		$this->assertDatabaseCount(PoolUrlChange::class, 2);
		$change = PoolUrlChange::query()->latest('id')->firstOrFail();
		$this->assertSame($miner->id, $change->miner->id);
		$this->get('/miners')->assertViewHas('miners', fn ($miners) => $miners->isEmpty());
		$this->patch($poolUrlEndpoint, ['pool_url' => 'stratum+tcp://again.example.com:3333'])->assertNotFound();
	}
}
