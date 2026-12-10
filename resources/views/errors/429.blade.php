@extends('layouts.app')

@section('title', 'Too many attempts')

@section('content')
	@php
		$headers = $exception->getHeaders();
		$waitSeconds = $headers['Retry-After'] ?? 60;
		$waitMinutes = (int) ceil($waitSeconds / 60);
		$waitText = ($waitSeconds > 120) ? $waitMinutes.' minutes' : $waitSeconds.' seconds';
		$previousUrl = url()->previous();
	@endphp

	<div class="card shadow-sm mx-auto auth-card">
		<div class="card-body p-4 text-center">
			<h1 class="h4 mb-3">Too many attempts</h1>
			<p>Please wait {{ $waitText }}, then try again.</p>
			<a class="btn btn-primary" href="{{ $previousUrl }}">Go back</a>
		</div>
	</div>
@endsection
