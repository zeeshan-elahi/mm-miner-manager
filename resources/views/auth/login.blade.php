@extends('layouts.app')

@section('title', 'Log in')

@section('content')
	<div class="card shadow-sm mx-auto auth-card">
		<div class="card-body p-4">
			<h1 class="h4 mb-3">Log in</h1>
			<form method="POST" action="{{ route('login') }}">
				@csrf
				<x-field name="email" label="Email" type="email" :value="old('email')" required autofocus autocomplete="email" />
				<x-field name="password" label="Password" type="password" required autocomplete="current-password" />
				<button type="submit" class="btn btn-primary w-100">Log in</button>
			</form>
			<p class="text-center mt-3 mb-0"><a href="{{ route('register') }}">Create an account</a></p>
		</div>
	</div>
@endsection
