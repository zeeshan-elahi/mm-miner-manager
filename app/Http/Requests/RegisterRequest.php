<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
	use DropsNonStringInput;

	public function rules(): array
	{
		$passwordRule = Password::defaults();

		return [
			'name' => ['bail', 'required', 'string', 'max:50'],
			// ASCII only: some database collations treat an accented address as the same account.
			'email' => ['bail', 'required', 'string', 'ascii', 'email', 'max:255', 'unique:users,email'],
			'password' => ['bail', 'required', 'string', 'confirmed', $passwordRule],
		];
	}

	protected function prepareForValidation(): void
	{
		$this->dropNonStringInput(['name', 'email', 'password', 'password_confirmation']);

		$submittedEmail = (string) $this->string('email');
		$email = Str::lower($submittedEmail);
		$this->merge(['email' => $email]);
	}
}
