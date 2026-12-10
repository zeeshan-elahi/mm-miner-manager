<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AvatarRequest extends FormRequest
{
	protected $errorBag = 'avatar';

	public function rules(): array
	{
		// The type is read from the file's content, not its name. The size limits also stop
		// a small file that decodes into a huge picture.
		return [
			'avatar' => ['bail', 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=3000,max_height=3000'],
		];
	}

	public function attributes(): array
	{
		return ['avatar' => 'profile picture'];
	}

	protected function getRedirectUrl(): string
	{
		$accountUrl = route('account.show');

		return $accountUrl.'#profile-picture';
	}
}
