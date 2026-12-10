<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\TwoFactorCodeRequest;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
	public function create(Request $request): View|RedirectResponse
	{
		if ($this->pendingUser($request) === null)
		{
			return $this->backToLogin($request);
		}

		return view('auth.two-factor-challenge');
	}

	public function store(TwoFactorCodeRequest $request, TwoFactorService $twoFactor): RedirectResponse
	{
		$user = $this->pendingUser($request);

		if ($user === null)
		{
			return $this->backToLogin($request);
		}

		$code = $request->validated('code');
		$isValid = ($twoFactor->verifyCode($user, $code) || $twoFactor->useRecoveryCode($user, $code)) ? true : false;

		if (! $isValid)
		{
			return redirect()->route('two-factor.challenge')->withErrors(['code' => 'That code is not valid.']);
		}

		$request->session()->forget('two_factor');
		Auth::login($user);
		$request->session()->regenerate();

		return redirect()->intended('/miners');
	}

	private function backToLogin(Request $request): RedirectResponse
	{
		$redirect = redirect()->route('login');

		if (! $request->session()->has('two_factor.user_id'))
		{
			return $redirect;
		}

		$request->session()->forget('two_factor');

		return $redirect->with('warning', 'That took too long. Please log in again.');
	}

	// The user who has passed the password check, for five minutes only.
	private function pendingUser(Request $request): ?User
	{
		$userId = $request->session()->get('two_factor.user_id');
		$expiresAt = $request->session()->get('two_factor.expires_at');

		if ($userId === null || $expiresAt < now()->getTimestamp())
		{
			return null;
		}

		return User::find($userId);
	}
}
