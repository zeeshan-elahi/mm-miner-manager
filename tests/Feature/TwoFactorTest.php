<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
	use RefreshDatabase;

	private Google2FA $google2fa;

	protected function setUp(): void
	{
		parent::setUp();

		$this->google2fa = new Google2FA;
	}

	public function test_turning_it_on_needs_the_password_and_a_valid_code(): void
	{
		$user = User::factory()->create();
		$this->actingAs($user);

		$this->post('/account/two-factor', ['password' => 'wrong'])->assertSessionHasErrors('password', null, 'two_factor');
		$this->post('/account/two-factor', ['password' => 'password']);
		$this->post('/account/two-factor/confirm', ['code' => 'abcdef'])->assertSessionHasErrors('code', null, 'two_factor');
		$user->refresh();
		$this->assertFalse($user->hasTwoFactorEnabled());

		$code = $this->google2fa->getCurrentOtp($user->two_factor_secret);
		$this->post('/account/two-factor/confirm', ['code' => $code])->assertRedirect('/account#two-factor');
		$this->get('/account')->assertSee('recovery codes');
		$this->get('/account')->assertDontSee('recovery codes');

		$user->refresh();
		$this->assertTrue($user->hasTwoFactorEnabled());
		$storedSecret = $user->getRawOriginal('two_factor_secret');
		$this->assertNotSame($user->two_factor_secret, $storedSecret);
	}

	public function test_the_password_alone_does_not_log_in(): void
	{
		$user = $this->userWithTwoFactor();

		$this->logInWithPassword($user)->assertRedirect('/two-factor-challenge');

		$this->assertGuest();
		$this->get('/miners')->assertRedirect('/login');
	}

	public function test_a_code_works_once(): void
	{
		$user = $this->userWithTwoFactor();
		$code = $this->google2fa->getCurrentOtp($user->two_factor_secret);

		$this->logInWithPassword($user);
		$this->post('/two-factor-challenge', ['code' => $code])->assertRedirect('/miners');
		$this->assertAuthenticatedAs($user);

		$this->post('/logout');
		$this->logInWithPassword($user);
		$this->post('/two-factor-challenge', ['code' => $code])->assertSessionHasErrors('code');
		$this->assertGuest();
	}

	public function test_a_recovery_code_works_once(): void
	{
		$user = User::factory()->create();
		$twoFactor = app(TwoFactorService::class);
		$twoFactor->startSetup($user);
		$recoveryCodes = $twoFactor->confirm($user);
		$recoveryCode = $recoveryCodes[0];

		$this->logInWithPassword($user);
		$this->post('/two-factor-challenge', ['code' => $recoveryCode])->assertRedirect('/miners');

		$this->post('/logout');
		$this->logInWithPassword($user);
		$this->post('/two-factor-challenge', ['code' => $recoveryCode])->assertSessionHasErrors('code');
		$this->assertGuest();
	}

	public function test_the_second_step_expires(): void
	{
		$user = $this->userWithTwoFactor();
		$this->logInWithPassword($user);
		$this->travel(6)->minutes();
		$code = $this->google2fa->getCurrentOtp($user->two_factor_secret);

		$this->post('/two-factor-challenge', ['code' => $code])->assertRedirect('/login');

		$this->assertGuest();
	}

	public function test_code_guesses_are_limited_per_minute(): void
	{
		$this->logInWithPassword($this->userWithTwoFactor());

		for ($attempt = 1; $attempt <= 5; $attempt++)
		{
			$this->post('/two-factor-challenge', ['code' => 'wrong']);
		}

		$this->post('/two-factor-challenge', ['code' => 'wrong'])->assertTooManyRequests();
	}

	public function test_code_guesses_are_limited_per_hour(): void
	{
		$user = $this->userWithTwoFactor();

		for ($round = 1; $round <= 4; $round++)
		{
			$this->logInWithPassword($user);

			for ($attempt = 1; $attempt <= 5; $attempt++)
			{
				$this->post('/two-factor-challenge', ['code' => 'wrong']);
			}

			$this->travel(2)->minutes();
		}

		$this->logInWithPassword($user);
		$this->post('/two-factor-challenge', ['code' => 'wrong'])->assertTooManyRequests();
	}

	public function test_codes_are_accepted_the_way_people_type_them(): void
	{
		$user = User::factory()->create();
		$twoFactor = app(TwoFactorService::class);
		$twoFactor->startSetup($user);
		$recoveryCodes = $twoFactor->confirm($user);
		$recoveryCode = $recoveryCodes[0];
		$this->assertMatchesRegularExpression('/^[a-hjkmnp-z2-9]{4}-[a-hjkmnp-z2-9]{4}-[a-hjkmnp-z2-9]{4}$/', $recoveryCode);

		$currentCode = $this->google2fa->getCurrentOtp($user->two_factor_secret);
		$spacedCode = substr($currentCode, 0, 3).' '.substr($currentCode, 3);
		$this->logInWithPassword($user);
		$this->post('/two-factor-challenge', ['code' => $spacedCode])->assertRedirect('/miners');

		$this->post('/logout');
		$typedRecoveryCode = ' '.strtoupper(str_replace('-', ' ', $recoveryCode));
		$this->logInWithPassword($user);
		$this->post('/two-factor-challenge', ['code' => $typedRecoveryCode])->assertRedirect('/miners');
	}

	public function test_cancel_abandons_an_unconfirmed_setup_only(): void
	{
		$user = User::factory()->create();
		app(TwoFactorService::class)->startSetup($user);
		$this->actingAs($user)->delete('/account/two-factor/setup');
		$user->refresh();
		$this->assertNull($user->two_factor_secret);

		$enabledUser = $this->userWithTwoFactor();
		$this->actingAs($enabledUser)->delete('/account/two-factor/setup');
		$enabledUser->refresh();
		$this->assertTrue($enabledUser->hasTwoFactorEnabled());
	}

	private function userWithTwoFactor(): User
	{
		$user = User::factory()->create();
		$twoFactor = app(TwoFactorService::class);
		$twoFactor->startSetup($user);
		$twoFactor->confirm($user);

		return $user;
	}

	// The factory's password is "password".
	private function logInWithPassword(User $user): TestResponse
	{
		return $this->post('/login', ['email' => $user->email, 'password' => 'password']);
	}
}
