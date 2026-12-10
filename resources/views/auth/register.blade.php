@extends('layouts.app')

@section('title', 'Register')

@section('content')
	<div class="card shadow-sm mx-auto auth-card">
		<div class="card-body p-4">
			<h1 class="h4 mb-3">Create an account</h1>
			<form method="POST" action="{{ route('register') }}">
				@csrf
				<x-field name="name" label="Name" :value="old('name')" required maxlength="50" autofocus autocomplete="name" />
				<x-field name="email" label="Email" type="email" :value="old('email')" required autocomplete="email" />
				<x-field name="password" label="Password" type="password" hint="At least 12 characters, with letters and numbers."
					required autocomplete="new-password" />
				<x-field name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
				<button type="submit" class="btn btn-primary w-100">Register</button>
			</form>
			<p class="text-center mt-3 mb-0"><a href="{{ route('login') }}">Already registered? Log in</a></p>
		</div>
	</div>
@endsection
