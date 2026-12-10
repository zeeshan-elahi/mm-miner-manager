@extends('layouts.app')

@section('title', 'Delete miner')

@section('content')
	<div class="card shadow-sm mx-auto auth-card border-danger">
		<div class="card-body p-4">
			<h1 class="h4 mb-3 text-break">Delete {{ $miner->name }}?</h1>
			<p>The miner is removed from your list. Its pool change history is kept in the audit log.</p>
			<form method="POST" action="{{ route('miners.destroy', $miner) }}">
				@csrf
				@method('DELETE')
				<button type="submit" class="btn btn-danger">Delete miner</button>
				<a class="btn btn-link" href="{{ route('miners.index') }}">Cancel</a>
			</form>
		</div>
	</div>
@endsection
