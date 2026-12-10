<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class TwoFactorCodeRequest extends FormRequest
{
	use DropsNonStringInput;

	public function rules(): array
	{
		return [
			'code' => ['bail', 'required', 'string', 'max:64'],
		];
	}

	// Apps show "123 456" and recovery codes have dashes: neither is part of the code.
	protected function prepareForValidation(): void
	{
		$this->dropNonStringInput(['code']);

		$submittedCode = (string) $this->input('code');
		$compactCode = preg_replace('/[\s-]+/', '', $submittedCode);
		$code = Str::lower($compactCode);
		$this->merge(['code' => $code]);
	}
}
