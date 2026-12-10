<?php

namespace App\Http\Requests;

trait DropsNonStringInput
{
	/**
	 * A field sent as a list would crash string handling, and again when the form is redisplayed.
	 * Emptying it lets the normal "required" message answer instead.
	 *
	 * @param  array<int, string>  $fields
	 */
	protected function dropNonStringInput(array $fields): void
	{
		foreach ($fields as $field)
		{
			$value = $this->input($field);

			if ($value !== null && ! is_string($value))
			{
				$this->merge([$field => null]);
			}
		}
	}
}
