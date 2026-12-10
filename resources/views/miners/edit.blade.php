@extends('layouts.app')

@section('title', 'Edit miner')

@section('content')
	<div class="card shadow-sm mx-auto auth-card">
		<div class="card-body p-4">
			<h1 class="h4 mb-3 text-break">Edit {{ $miner->name }}</h1>
			<form method="POST" action="{{ route('miners.update', $miner) }}">
				@csrf
				@method('PUT')
				<x-field name="name" label="Name" :value="old('name', $miner->name)" required maxlength="100" />
				<x-field name="ip_address" label="IP address" :value="old('ip_address', $miner->ip_address)" required />
				<x-field name="worker_name" label="Worker name" :value="old('worker_name', $miner->worker_name)"
					hint="Letters, numbers, dots, dashes and underscores" required maxlength="100" />
				<button type="submit" class="btn btn-primary">Save</button>
				<a class="btn btn-link" href="{{ route('miners.index') }}">Cancel</a>
			</form>
		</div>
	</div>
@endsection
