<?php

namespace App\Http\Requests;

use App\Rules\PoolUrl;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdatePoolUrlRequest extends FormRequest
{
	use DropsNonStringInput;

	// Runs before validation, so a non-owner learns nothing from validation messages.
	public function authorize(): Response
	{
		$miner = $this->route('miner');

		return Gate::inspect('update', $miner);
	}

	public function rules(): array
	{
		$poolUrlRule = new PoolUrl;

		return [
			'pool_url' => ['bail', 'required', 'string', 'max:255', $poolUrlRule],
		];
	}

	protected function prepareForValidation(): void
	{
		// One error bag per miner, so a message appears next to the form that caused it.
		$this->errorBag = 'miner_'.$this->route('miner')->public_id;
		$this->dropNonStringInput(['pool_url']);
	}

	protected function getRedirectUrl(): string
	{
		$listUrl = route('miners.index');

		return $listUrl.'#miner-'.$this->route('miner')->public_id;
	}
}
