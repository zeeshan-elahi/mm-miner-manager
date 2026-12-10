<?php

namespace App\Http\Requests;

use App\Rules\PoolUrl;
use Illuminate\Foundation\Http\FormRequest;

class StoreMinerRequest extends FormRequest
{
	use DropsNonStringInput;
	use MinerDetailRules;

	public function rules(): array
	{
		$poolUrlRule = new PoolUrl;

		$detailRules = $this->detailRules();
		$poolUrlRules = ['bail', 'required', 'string', 'max:255', $poolUrlRule];

		return $detailRules + ['pool_url' => $poolUrlRules];
	}

	protected function prepareForValidation(): void
	{
		$this->dropNonStringInput(['name', 'ip_address', 'pool_url', 'worker_name']);
	}

	// Back to the add form itself, which sits below the list.
	protected function getRedirectUrl(): string
	{
		$listUrl = route('miners.index');

		return $listUrl.'#add-miner';
	}
}
