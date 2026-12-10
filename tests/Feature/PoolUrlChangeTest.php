<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\PoolUrlChange;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PoolUrlChangeTest extends TestCase
{
	use RefreshDatabase;

	public function test_every_change_is_written_to_the_audit_log(): void
	{
		$this->freezeSecond();
		$miner = Miner::factory()->create(['pool_url' => 'stratum+tcp://old.example.com:3333']);
		$updateUrl = route('miners.pool-url.update', $miner);

		$this->actingAs($miner->user)
			->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
			->patch($updateUrl, ['pool_url' => 'stratum+ssl://new.example.com:443'])
			->assertSessionHasNoErrors();

		$change = PoolUrlChange::sole();
		$this->assertSame($miner->id, $change->miner_id);
		$this->assertSame($miner->user_id, $change->user_id);
		$this->assertSame('stratum+tcp://old.example.com:3333', $change->old_pool_url);
		$this->assertSame('stratum+ssl://new.example.com:443', $change->new_pool_url);
		$this->assertSame('203.0.113.7', $change->ip_address);
		$this->assertEquals(now(), $change->created_at);
	}

	public function test_saving_the_same_url_writes_nothing(): void
	{
		$miner = Miner::factory()->create();
		$updateUrl = route('miners.pool-url.update', $miner);

		$this->actingAs($miner->user)->patch($updateUrl, ['pool_url' => $miner->pool_url]);

		$this->assertDatabaseCount(PoolUrlChange::class, 0);
	}

	#[DataProvider('invalidPoolUrls')]
	public function test_an_invalid_pool_url_is_rejected(string $poolUrl): void
	{
		$miner = Miner::factory()->create();
		$originalPoolUrl = $miner->pool_url;
		$updateUrl = route('miners.pool-url.update', $miner);
		$errorBag = 'miner_'.$miner->public_id;

		$response = $this->actingAs($miner->user)->patch($updateUrl, ['pool_url' => $poolUrl]);

		$response->assertSessionHasErrors('pool_url', null, $errorBag);
		$miner->refresh();
		$this->assertSame($originalPoolUrl, $miner->pool_url);
	}

	public static function invalidPoolUrls(): array
	{
		return [
			'wrong scheme' => ['http://pool.example.com:3333'],
			'no port' => ['stratum+tcp://pool.example.com'],
			'port out of range' => ['stratum+tcp://pool.example.com:70000'],
			'impossible address' => ['stratum+tcp://999.1.1.1:3333'],
			'space in host' => ['stratum+tcp://pool example.com:3333'],
			'path after port' => ['stratum+tcp://pool.example.com:3333/path'],
			'credentials in url' => ['stratum+tcp://user:secret@pool.example.com:3333'],
			'markup' => ['stratum+tcp://<script>:3333'],
		];
	}

	public function test_the_endpoint_is_rate_limited(): void
	{
		$miner = Miner::factory()->create();
		$updateUrl = route('miners.pool-url.update', $miner);
		$this->actingAs($miner->user);

		for ($port = 1; $port <= 5; $port++)
		{
			$poolUrl = 'stratum+tcp://pool.example.com:'.$port;
			$this->patch($updateUrl, ['pool_url' => $poolUrl])->assertRedirect();
		}

		$this->patch($updateUrl, ['pool_url' => 'stratum+tcp://pool.example.com:6'])->assertTooManyRequests();
		$this->assertDatabaseCount(PoolUrlChange::class, 5);
	}
}
