@props(['name', 'label', 'id' => null, 'type' => 'text', 'value' => '', 'hint' => null, 'bag' => 'default'])

@php
	$inputId = $id ?? $name;
	$message = $errors->getBag($bag)->first($name);
	$hasError = ($message !== '') ? true : false;
	// A field sent as a list comes back as an array, which cannot be printed.
	$value = is_string($value) ? $value : '';
@endphp

<div class="mb-3">
	<label class="form-label" for="{{ $inputId }}">{{ $label }}</label>
	<input id="{{ $inputId }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
		{{ $attributes->class(['form-control', 'is-invalid' => $hasError]) }}>
	@if ($hasError)
		<div class="invalid-feedback d-block">{{ $message }}</div>
	@endif
	@if ($hint)
		<div class="form-text">{{ $hint }}</div>
	@endif
</div>
