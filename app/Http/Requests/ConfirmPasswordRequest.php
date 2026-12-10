<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmPasswordRequest extends FormRequest
{
	protected $errorBag = 'two_factor';

	public function rules(): array
	{
		return [
			'password' => ['bail', 'required', 'string', 'current_password'],
		];
	}

	protected function getRedirectUrl(): string
	{
		$accountUrl = route('account.show');

		return $accountUrl.'#two-factor';
	}
}
