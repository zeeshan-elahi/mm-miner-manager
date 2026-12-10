@extends('layouts.app')

@section('title', 'Your miners')

@section('content')
	<div class="d-flex justify-content-between align-items-center mb-3">
		<h1 class="h4 mb-0">Your miners</h1>
		<a class="btn btn-primary" href="#add-miner">Add a miner</a>
	</div>

	@forelse ($miners as $miner)
		@php
			$bagName = 'miner_'.$miner->public_id;
			$bag = $errors->getBag($bagName);
			$poolUrl = $bag->any() ? old('pool_url') : $miner->pool_url;
			$inputId = 'pool_url_'.$miner->public_id;
		@endphp
		<section class="card shadow-sm mb-3 jump-target" id="miner-{{ $miner->public_id }}">
			<div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
				<div class="text-break">
					<h3 class="h6 mb-0">{{ $miner->name }}</h3>
					<small class="text-body-secondary">IP {{ $miner->ip_address }} · Worker {{ $miner->worker_name }}</small>
				</div>
				<div class="d-flex gap-2">
					<a class="btn btn-outline-primary btn-sm" href="{{ route('miners.edit', $miner) }}">Edit</a>
					<a class="btn btn-outline-danger btn-sm" href="{{ route('miners.delete', $miner) }}">Delete</a>
				</div>
			</div>
			<div class="card-body">
				<form method="POST" action="{{ route('miners.pool-url.update', $miner) }}">
					@csrf
					@method('PATCH')
					<x-field name="pool_url" label="Pool URL" :id="$inputId" :bag="$bagName" :value="$poolUrl" required maxlength="255" />
					<button type="submit" class="btn btn-primary btn-sm">Update pool URL</button>
				</form>

				@if ($miner->poolUrlChanges->isNotEmpty())
					@php
						$totalChanges = $miner->pool_url_changes_count;
						$shownChanges = $miner->poolUrlChanges->count();
						$historyCount = $totalChanges > $shownChanges ? 'latest '.$shownChanges.' of '.$totalChanges : $totalChanges;
					@endphp
					<details class="mt-3">
						<summary class="text-body-secondary">Pool and worker history ({{ $historyCount }})</summary>
						<div class="table-responsive mt-2">
							<table class="table table-sm table-striped small text-nowrap mb-0">
								<thead>
									<tr><th>When (UTC)</th><th>Old pool URL</th><th>New pool URL</th><th>Old worker</th><th>New worker</th><th>From IP</th></tr>
								</thead>
								<tbody>
									@foreach ($miner->poolUrlChanges as $change)
										<tr>
											<td>{{ $change->created_at }}</td>
											<td>{{ $change->old_pool_url ?? 'Miner added' }}</td>
											<td>{{ $change->new_pool_url ?? 'Miner deleted' }}</td>
											<td>{{ $change->old_worker_name ?? '-' }}</td>
											<td>{{ $change->new_worker_name ?? '-' }}</td>
											<td>{{ $change->ip_address }}</td>
										</tr>
									@endforeach
								</tbody>
							</table>
						</div>
					</details>
				@endif
			</div>
		</section>
	@empty
		<div class="alert alert-light border">No miners yet. Add your first one below.</div>
	@endforelse

	<section class="card shadow-sm jump-target" id="add-miner">
		<div class="card-header bg-white"><h2 class="h6 mb-0">Add a miner</h2></div>
		<div class="card-body">
			@php
				$hasErrors = $errors->any();
			@endphp
			@if ($hasErrors)
				<div class="alert alert-danger" role="alert">The miner was not added. Please fix the fields below.</div>
			@endif
			<form method="POST" action="{{ route('miners.store') }}">
				@csrf
				<div class="row">
					<div class="col-md-6">
						<x-field name="name" label="Name" :value="$hasErrors ? old('name') : ''" required maxlength="100" />
					</div>
					<div class="col-md-6">
						<x-field name="ip_address" label="IP address" :value="$hasErrors ? old('ip_address') : ''" required />
					</div>
					<div class="col-md-6">
						<x-field name="pool_url" label="Pool URL" id="new_pool_url" :value="$hasErrors ? old('pool_url') : ''"
							hint="stratum+tcp:// or stratum+ssl://, with a port" required maxlength="255"
							placeholder="stratum+tcp://pool.example.com:3333" />
					</div>
					<div class="col-md-6">
						<x-field name="worker_name" label="Worker name" :value="$hasErrors ? old('worker_name') : ''"
							hint="Letters, numbers, dots, dashes and underscores" required maxlength="100" />
					</div>
				</div>
				<button type="submit" class="btn btn-primary">Add miner</button>
			</form>
		</div>
	</section>
@endsection
