<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
	use DropsNonStringInput;

	public function rules(): array
	{
		return [
			'email' => ['bail', 'required', 'string', 'ascii', 'email'],
			'password' => ['bail', 'required', 'string'],
		];
	}

	protected function prepareForValidation(): void
	{
		$this->dropNonStringInput(['email', 'password']);

		$submittedEmail = (string) $this->string('email');
		$email = Str::lower($submittedEmail);
		$this->merge(['email' => $email]);
	}
}
