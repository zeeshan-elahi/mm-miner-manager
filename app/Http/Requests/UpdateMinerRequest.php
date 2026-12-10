<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateMinerRequest extends FormRequest
{
	use DropsNonStringInput;
	use MinerDetailRules;

	public function authorize(): Response
	{
		$miner = $this->route('miner');

		return Gate::inspect('update', $miner);
	}

	// There is no pool_url rule on purpose: it only changes through its own audited endpoint.
	public function rules(): array
	{
		return $this->detailRules();
	}

	protected function prepareForValidation(): void
	{
		$this->dropNonStringInput(['name', 'ip_address', 'worker_name']);
	}

	protected function getRedirectUrl(): string
	{
		$miner = $this->route('miner');

		return route('miners.edit', $miner);
	}
}
