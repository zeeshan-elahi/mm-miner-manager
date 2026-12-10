<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
	private const ISSUER = 'Miner Manager';

	private const RECOVERY_CODE_COUNT = 8;

	private const RECOVERY_CODE_LENGTH = 12;

	// Lower case, without the look-alikes 0 and o, 1, l and i.
	private const RECOVERY_CODE_ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

	public function __construct(private Google2FA $google2fa)
	{
	}

	public function startSetup(User $user): void
	{
		$secret = $this->google2fa->generateSecretKey(32);

		$user->forceFill([
			'two_factor_secret' => $secret,
			'two_factor_recovery_codes' => null,
			'two_factor_confirmed_at' => null,
			'two_factor_last_used_step' => null,
		])->save();
	}

	public function qrCodeDataUri(User $user): string
	{
		$url = $this->google2fa->getQRCodeUrl(self::ISSUER, $user->email, $user->two_factor_secret);
		$style = new RendererStyle(200);
		$backEnd = new SvgImageBackEnd;
		$renderer = new ImageRenderer($style, $backEnd);
		$writer = new Writer($renderer);
		$svg = $writer->writeString($url);

		return 'data:image/svg+xml;base64,'.base64_encode($svg);
	}

	/**
	 * Accept a code once: the time step is stored by a conditional update, so the same code
	 * cannot be replayed, even by two requests arriving together.
	 */
	public function verifyCode(User $user, string $code): bool
	{
		$secret = $user->two_factor_secret;

		if ($secret === null)
		{
			return false;
		}

		$lastUsedStep = $user->two_factor_last_used_step ?? 0;
		$step = $this->google2fa->verifyKeyNewer($secret, $code, $lastUsedStep);

		if ($step === false)
		{
			return false;
		}

		$updated = User::query()
			->whereKey($user->id)
			->where(function ($query) use ($step) {
				$query->whereNull('two_factor_last_used_step')->orWhere('two_factor_last_used_step', '<', $step);
			})
			->update(['two_factor_last_used_step' => $step]);

		return $updated === 1;
	}

	/**
	 * Turn two-factor on and return the recovery codes. Only their hashes are stored,
	 * so this is the one time they can be shown.
	 *
	 * @return array<int, string>
	 */
	public function confirm(User $user): array
	{
		$codes = [];
		$hashes = [];

		for ($index = 0; $index < self::RECOVERY_CODE_COUNT; $index++)
		{
			$code = $this->randomRecoveryCode();
			// Shown in groups of four. The dashes are not part of the code.
			$groups = str_split($code, 4);
			$codes[] = implode('-', $groups);
			$hashes[] = $this->hashRecoveryCode($code);
		}

		$confirmedAt = now();

		$user->forceFill([
			'two_factor_recovery_codes' => $hashes,
			'two_factor_confirmed_at' => $confirmedAt,
		])->save();

		return $codes;
	}

	public function useRecoveryCode(User $user, string $code): bool
	{
		$hash = $this->hashRecoveryCode($code);

		return DB::transaction(function () use ($user, $hash) {
			$lockedUser = User::query()->lockForUpdate()->findOrFail($user->id, ['id', 'two_factor_recovery_codes']);
			$hashes = $lockedUser->two_factor_recovery_codes ?? [];

			if (! in_array($hash, $hashes, true))
			{
				return false;
			}

			$remaining = array_values(array_diff($hashes, [$hash]));
			$lockedUser->forceFill(['two_factor_recovery_codes' => $remaining])->save();

			return true;
		});
	}

	public function disable(User $user): void
	{
		$user->forceFill([
			'two_factor_secret' => null,
			'two_factor_recovery_codes' => null,
			'two_factor_confirmed_at' => null,
			'two_factor_last_used_step' => null,
		])->save();
	}

	private function randomRecoveryCode(): string
	{
		$lastIndex = strlen(self::RECOVERY_CODE_ALPHABET) - 1;
		$code = '';

		for ($position = 0; $position < self::RECOVERY_CODE_LENGTH; $position++)
		{
			$index = random_int(0, $lastIndex);
			$code .= self::RECOVERY_CODE_ALPHABET[$index];
		}

		return $code;
	}

	// The codes are long and random, so a fast hash is enough.
	private function hashRecoveryCode(string $code): string
	{
		return hash('sha256', $code);
	}
}
