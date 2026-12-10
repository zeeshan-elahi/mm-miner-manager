<?php

namespace App\Http\Controllers;

use App\Http\Requests\AvatarRequest;
use App\Services\AvatarService;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountController extends Controller
{
	public function show(Request $request, TwoFactorService $twoFactor): View
	{
		$user = $request->user();
		$isSettingUp = ($user->two_factor_secret !== null && ! $user->hasTwoFactorEnabled()) ? true : false;
		$qrCode = $isSettingUp ? $twoFactor->qrCodeDataUri($user) : null;

		$encryptedCodes = $request->session()->get('recovery_codes');
		$recoveryCodes = $encryptedCodes === null ? [] : Crypt::decrypt($encryptedCodes);

		return view('account.show', ['user' => $user, 'qrCode' => $qrCode, 'recoveryCodes' => $recoveryCodes]);
	}

	public function updateAvatar(AvatarRequest $request, AvatarService $avatars): RedirectResponse
	{
		$user = $request->user();
		$file = $request->file('avatar');
		$avatars->replace($user, $file);

		return redirect()->route('account.show')->with('status', 'Profile picture updated.');
	}

	// No id in the URL: a user can only ever be served their own picture.
	public function avatar(Request $request): StreamedResponse
	{
		$path = $request->user()->avatar_path;
		abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

		$headers = ['Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff'];

		return Storage::disk('local')->response($path, 'avatar.jpg', $headers);
	}
}
