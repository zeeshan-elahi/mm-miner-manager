@extends('layouts.app')

@section('title', 'Page not found')

@section('content')
	<div class="card shadow-sm mx-auto auth-card">
		<div class="card-body p-4 text-center">
			<h1 class="h4 mb-3">Page not found</h1>
			<p>This page does not exist, or the miner was deleted.</p>
			<a class="btn btn-primary" href="{{ route('miners.index') }}">Back to your miners</a>
		</div>
	</div>
@endsection
