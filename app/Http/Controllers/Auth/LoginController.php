<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
	public function create(): View
	{
		return view('auth.login');
	}

	public function store(LoginRequest $request): RedirectResponse
	{
		$credentials = $request->validated();

		// Checks the password without logging in, because a second factor may still be needed.
		if (! Auth::validate($credentials))
		{
			return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
		}

		$user = Auth::getLastAttempted();
		$request->session()->regenerate();

		if ($user->hasTwoFactorEnabled())
		{
			$expiresAt = now()->addMinutes(5)->getTimestamp();
			$request->session()->put('two_factor.user_id', $user->id);
			$request->session()->put('two_factor.expires_at', $expiresAt);

			return redirect()->route('two-factor.challenge');
		}

		Auth::login($user);

		return redirect()->intended('/miners');
	}

	public function destroy(Request $request): RedirectResponse
	{
		Auth::logout();
		$request->session()->invalidate();
		$request->session()->regenerateToken();

		return redirect()->route('login');
	}
}
