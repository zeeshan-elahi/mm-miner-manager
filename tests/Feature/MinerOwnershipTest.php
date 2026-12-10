<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\PoolUrlChange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MinerOwnershipTest extends TestCase
{
	use RefreshDatabase;

	public function test_a_user_cannot_change_another_users_miner(): void
	{
		$miner = Miner::factory()->create();
		$intruder = User::factory()->create();
		$originalPoolUrl = $miner->pool_url;
		$updateUrl = route('miners.pool-url.update', $miner);

		$response = $this->actingAs($intruder)->patch($updateUrl, ['pool_url' => 'stratum+tcp://attacker.example.com:3333']);

		$response->assertNotFound();
		$miner->refresh();
		$this->assertSame($originalPoolUrl, $miner->pool_url);
		$this->assertDatabaseCount(PoolUrlChange::class, 0);
	}

	public function test_a_non_owner_gets_no_validation_feedback(): void
	{
		$miner = Miner::factory()->create();
		$intruder = User::factory()->create();
		$updateUrl = route('miners.pool-url.update', $miner);

		$response = $this->actingAs($intruder)->patch($updateUrl, ['pool_url' => 'nonsense']);

		$response->assertNotFound();
		$response->assertSessionHasNoErrors();
	}

	public function test_a_user_sees_only_their_own_miners(): void
	{
		$user = User::factory()->create();
		Miner::factory()->for($user)->create(['name' => 'my-rig']);
		Miner::factory()->create(['name' => 'someone-elses-rig']);

		$response = $this->actingAs($user)->get('/miners');

		$response->assertSee('my-rig');
		$response->assertDontSee('someone-elses-rig');
	}

	public function test_a_new_miner_belongs_to_the_signed_in_user_even_if_another_id_is_posted(): void
	{
		$user = User::factory()->create();
		$otherUser = User::factory()->create();
		$attributes = [
			'name' => 'rig-1',
			'ip_address' => '10.0.0.5',
			'pool_url' => 'stratum+ssl://pool.example.com:443',
			'worker_name' => 'worker.1',
			'user_id' => $otherUser->id,
		];

		$this->actingAs($user)->post('/miners', $attributes)->assertSessionHasNoErrors();

		$this->assertDatabaseHas(Miner::class, ['name' => 'rig-1', 'user_id' => $user->id]);
	}

	public function test_a_guest_is_sent_to_login(): void
	{
		$miner = Miner::factory()->create();
		$updateUrl = route('miners.pool-url.update', $miner);

		$this->get('/miners')->assertRedirect('/login');
		$this->patch($updateUrl, ['pool_url' => 'stratum+tcp://pool.example.com:1'])->assertRedirect('/login');
	}

	public function test_another_users_miner_looks_exactly_like_a_missing_one(): void
	{
		config(['app.debug' => false]);
		$miner = Miner::factory()->create();
		$this->actingAs(User::factory()->create());
		$foreignUrl = route('miners.pool-url.update', $miner);
		$unknownId = (string) Str::uuid();
		$missingUrl = route('miners.pool-url.update', $unknownId);

		$foreign = $this->patchJson($foreignUrl, ['pool_url' => 'x'])->assertNotFound();
		$missing = $this->patchJson($missingUrl, ['pool_url' => 'x'])->assertNotFound();

		$this->assertSame($foreign->getContent(), $missing->getContent());
		$foreignCaching = $foreign->headers->get('Cache-Control');
		$missingCaching = $missing->headers->get('Cache-Control');
		$this->assertSame($foreignCaching, $missingCaching);
	}

	public function test_adding_miners_is_rate_limited(): void
	{
		$this->actingAs(User::factory()->create());

		for ($attempt = 1; $attempt <= 10; $attempt++)
		{
			$this->post('/miners', []);
		}

		$this->post('/miners', [])->assertTooManyRequests();
	}

	public function test_a_miner_address_carries_the_public_id_and_not_the_database_number(): void
	{
		$miner = Miner::factory()->create();
		$owner = $miner->user;
		$editUrl = route('miners.edit', $miner);
		$expectedPath = '/miners/'.$miner->public_id.'/edit';
		$expectedUrl = url($expectedPath);
		$urlByNumber = '/miners/'.$miner->id.'/edit';

		$this->assertSame($expectedUrl, $editUrl);
		$this->actingAs($owner)->get($editUrl)->assertOk();
		$this->actingAs($owner)->get($urlByNumber)->assertNotFound();
	}

	public function test_public_ids_are_random_and_not_built_from_the_time(): void
	{
		$first = Miner::factory()->create();
		$second = Miner::factory()->create();
		$firstStart = substr($first->public_id, 0, 8);
		$secondStart = substr($second->public_id, 0, 8);

		// Time-based UUIDs made together start with the same characters.
		$this->assertNotSame($firstStart, $secondStart);
	}
}
