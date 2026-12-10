<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmPasswordRequest;
use App\Http\Requests\TwoFactorCodeRequest;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class TwoFactorController extends Controller
{
	public function store(ConfirmPasswordRequest $request, TwoFactorService $twoFactor): RedirectResponse
	{
		$user = $request->user();

		// Never overwrite a working secret: it has to be disabled first.
		if (! $user->hasTwoFactorEnabled())
		{
			$twoFactor->startSetup($user);
		}

		return redirect()->route('account.show')->withFragment('two-factor');
	}

	public function confirm(TwoFactorCodeRequest $request, TwoFactorService $twoFactor): RedirectResponse
	{
		$user = $request->user();
		$code = $request->validated('code');

		if ($user->hasTwoFactorEnabled())
		{
			return redirect()->route('account.show');
		}

		if (! $twoFactor->verifyCode($user, $code))
		{
			return redirect()->route('account.show')
				->withErrors(['code' => 'That code is not valid.'], 'two_factor')
				->withFragment('two-factor');
		}

		$recoveryCodes = $twoFactor->confirm($user);
		// Kept for one request, and encrypted so the stored session never holds a usable code.
		$encryptedCodes = Crypt::encrypt($recoveryCodes);

		return redirect()->route('account.show')->with('recovery_codes', $encryptedCodes)->withFragment('two-factor');
	}

	// Abandons a setup that was never confirmed. A working one still needs the password to turn off.
	public function cancel(Request $request, TwoFactorService $twoFactor): RedirectResponse
	{
		$user = $request->user();

		if (! $user->hasTwoFactorEnabled())
		{
			$twoFactor->disable($user);
		}

		return redirect()->route('account.show');
	}

	public function destroy(ConfirmPasswordRequest $request, TwoFactorService $twoFactor): RedirectResponse
	{
		$user = $request->user();
		$twoFactor->disable($user);

		return redirect()->route('account.show')->with('status', 'Two-factor login turned off.');
	}
}
