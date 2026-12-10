<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
	use RefreshDatabase;

	public function test_a_visitor_can_register_and_log_out(): void
	{
		$attributes = [
			'name' => 'New User',
			'email' => 'New.User@Example.com',
			'password' => 'Test-pass-123',
			'password_confirmation' => 'Test-pass-123',
		];

		$this->post('/register', $attributes)->assertRedirect('/miners');

		$this->assertAuthenticated();
		$this->assertDatabaseHas(User::class, ['email' => 'new.user@example.com']);
		$this->post('/logout')->assertRedirect('/login');
		$this->assertGuest();
	}

	public function test_the_home_page_leads_to_the_miners_list(): void
	{
		$this->get('/')->assertRedirect('/miners');
	}

	public function test_a_wrong_password_does_not_log_in(): void
	{
		$user = User::factory()->create();

		$response = $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);

		$response->assertSessionHasErrors('email');
		$this->assertGuest();
	}

	public function test_login_attempts_are_rate_limited(): void
	{
		$user = User::factory()->create();
		$credentials = ['email' => $user->email, 'password' => 'wrong'];

		for ($attempt = 1; $attempt <= 5; $attempt++)
		{
			$this->post('/login', $credentials);
		}

		$this->post('/login', $credentials)->assertTooManyRequests();
	}

	public function test_list_shaped_input_is_a_validation_error_not_a_crash(): void
	{
		$this->post('/login', ['email' => ['a'], 'password' => ['b']])->assertSessionHasErrors(['email', 'password']);
		$this->from('/register')->followingRedirects()->post('/register', ['name' => ['a'], 'email' => ['b']])->assertOk();
		$this->from('/login')->followingRedirects()->post('/login', ['email' => ['a']])->assertOk();
	}

	public function test_an_accented_email_is_refused(): void
	{
		$attributes = ['name' => 'A', 'email' => 'usér@example.com', 'password' => 'Test-pass-123', 'password_confirmation' => 'Test-pass-123'];

		$this->post('/register', $attributes)->assertSessionHasErrors('email');

		$this->assertGuest();
	}

	public function test_a_weak_password_is_refused(): void
	{
		$attributes = ['name' => 'A', 'email' => 'a@example.com', 'password' => 'password', 'password_confirmation' => 'password'];

		$this->post('/register', $attributes)->assertSessionHasErrors('password');

		$this->assertGuest();
	}

	public function test_an_over_long_name_is_refused(): void
	{
		$name = str_repeat('a', 51);
		$attributes = ['name' => $name, 'email' => 'a@example.com', 'password' => 'Test-pass-123', 'password_confirmation' => 'Test-pass-123'];

		$this->post('/register', $attributes)->assertSessionHasErrors('name');

		$this->assertGuest();
	}

	public function test_signed_in_pages_are_not_cached(): void
	{
		$user = User::factory()->create();

		$response = $this->actingAs($user)->get('/miners');

		$cacheControl = $response->headers->get('Cache-Control');
		$this->assertStringContainsString('no-store', $cacheControl);
	}

	public function test_the_rate_limit_page_says_how_long_to_wait(): void
	{
		$credentials = ['email' => 'a@example.com', 'password' => 'wrong'];

		for ($attempt = 1; $attempt <= 5; $attempt++)
		{
			$this->post('/login', $credentials);
		}

		$this->post('/login', $credentials)->assertTooManyRequests()->assertSee('seconds, then try again');
	}

	public function test_list_shaped_miner_input_does_not_break_the_page(): void
	{
		$user = User::factory()->create();
		$miner = Miner::factory()->for($user)->create();
		$editUrl = route('miners.edit', $miner);
		$updateUrl = route('miners.update', $miner);
		$poolUrlEndpoint = route('miners.pool-url.update', $miner);
		$this->actingAs($user);

		$this->from('/miners')->followingRedirects()->post('/miners', ['name' => ['a'], 'pool_url' => ['b']])->assertOk();
		$this->from($editUrl)->followingRedirects()->put($updateUrl, ['name' => ['a']])->assertOk();
		$this->from('/miners')->followingRedirects()->patch($poolUrlEndpoint, ['pool_url' => ['a']])->assertOk();
	}

	public function test_reloading_a_form_address_goes_back_to_the_list(): void
	{
		$user = User::factory()->create();

		$this->actingAs($user)->get('/account/two-factor/confirm')->assertRedirect('/miners');
	}

	public function test_a_missing_page_offers_a_way_back(): void
	{
		$user = User::factory()->create();

		$response = $this->actingAs($user)->get('/miners/999/edit');

		$response->assertNotFound()->assertSee('Back to your miners');
		$this->get('/no-such-page')->assertNotFound()->assertSee('Back to your miners');
	}
}
