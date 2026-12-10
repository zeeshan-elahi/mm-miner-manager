<?php

namespace App\Http\Requests;

trait MinerDetailRules
{
	/**
	 * Rules for the fields shared by adding and editing. The pool URL is not one of them.
	 *
	 * @return array<string, array<int, string>>
	 */
	protected function detailRules(): array
	{
		return [
			'name' => ['bail', 'required', 'string', 'max:100'],
			'ip_address' => ['bail', 'required', 'string', 'ip'],
			'worker_name' => ['bail', 'required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9._-]+\z/'],
		];
	}
}
