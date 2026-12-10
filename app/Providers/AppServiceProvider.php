<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
	public function boot(): void
	{
		Password::defaults(function () {
			return Password::min(12)->letters()->numbers();
		});

		RateLimiter::for('miners', function (Request $request) {
			$userId = $request->user()->id;

			return Limit::perMinute(10)->by($userId);
		});

		RateLimiter::for('pool-url', function (Request $request) {
			$userId = $request->user()->id;

			return Limit::perMinute(5)->by($userId);
		});

		RateLimiter::for('login', function (Request $request) {
			$submittedValue = $request->input('email');
			$submittedEmail = is_string($submittedValue) ? $submittedValue : '';
			$email = Str::lower($submittedEmail);
			$ipAddress = $request->ip();
			$accountKey = $email.'|'.$ipAddress;
			$perAccount = Limit::perMinute(5)->by($accountKey);
			$perAddress = Limit::perMinute(20)->by($ipAddress);

			return [$perAccount, $perAddress];
		});

		// Keyed on the account being signed in to, so changing address does not reset the count.
		RateLimiter::for('two-factor', function (Request $request) {
			$pendingUserId = $request->session()->get('two_factor.user_id') ?? $request->ip();

			$perMinute = Limit::perMinute(5)->by('minute|'.$pendingUserId);
			$perHour = Limit::perHour(20)->by('hour|'.$pendingUserId);

			return [$perMinute, $perHour];
		});

		// Covers password re-entry, setup codes and uploads.
		RateLimiter::for('account', function (Request $request) {
			$userId = $request->user()->id;

			return Limit::perMinute(10)->by($userId);
		});

		RateLimiter::for('register', function (Request $request) {
			$ipAddress = $request->ip();

			return Limit::perMinute(5)->by($ipAddress);
		});
	}
}
