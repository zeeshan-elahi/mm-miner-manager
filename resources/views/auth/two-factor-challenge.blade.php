@extends('layouts.app')

@section('title', 'Two-factor login')

@section('content')
	<div class="card shadow-sm mx-auto auth-card">
		<div class="card-body p-4">
			<h1 class="h4 mb-3">Two-factor login</h1>
			<form method="POST" action="{{ route('two-factor.challenge') }}">
				@csrf
				<x-field name="code" label="Code" hint="From your authenticator app, or one of your recovery codes."
					required autofocus autocomplete="one-time-code" />
				<button type="submit" class="btn btn-primary w-100">Verify</button>
			</form>
			<p class="text-center mt-3 mb-0"><a href="{{ route('login') }}">Back to log in</a></p>
		</div>
	</div>
@endsection
