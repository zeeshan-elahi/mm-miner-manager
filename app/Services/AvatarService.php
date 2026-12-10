<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AvatarService
{
	/**
	 * Store a new picture drawn from the upload's pixels. The uploaded bytes are never saved,
	 * so code hidden in a file is dropped. The name and extension are chosen here, and the disk
	 * is outside the web root.
	 */
	public function replace(User $user, UploadedFile $file): void
	{
		$jpeg = $this->toJpeg($file);
		$randomName = Str::random(40);
		$path = 'avatars/'.$randomName.'.jpg';

		$isStored = Storage::disk('local')->put($path, $jpeg);

		if (! $isStored)
		{
			throw $this->rejection('The picture could not be saved. Please try again.');
		}

		$previousPath = $user->avatar_path;
		$user->forceFill(['avatar_path' => $path])->save();

		if ($previousPath !== null)
		{
			Storage::disk('local')->delete($previousPath);
		}
	}

	private function toJpeg(UploadedFile $file): string
	{
		$sourcePath = $file->getRealPath();
		$contents = file_get_contents($sourcePath);
		$source = @imagecreatefromstring($contents);

		if ($source === false)
		{
			throw $this->rejection('The file is not a readable image.');
		}

		$width = imagesx($source);
		$height = imagesy($source);
		$canvas = imagecreatetruecolor($width, $height);
		$white = imagecolorallocate($canvas, 255, 255, 255);
		imagefill($canvas, 0, 0, $white);
		imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);

		ob_start();
		imagejpeg($canvas, null, 85);

		return ob_get_clean();
	}

	private function rejection(string $message): ValidationException
	{
		$redirectUrl = route('account.show').'#profile-picture';

		return ValidationException::withMessages(['avatar' => $message])
			->errorBag('avatar')
			->redirectTo($redirectUrl);
	}
}
