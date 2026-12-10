<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>@yield('title', 'Miner Manager') · Miner Manager</title>
	<link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
	<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
	<nav class="navbar bg-dark border-bottom mb-4" data-bs-theme="dark">
		<div class="container">
			<span class="navbar-brand fw-semibold">Miner Manager</span>
			@auth
				@php
					$signedInUser = auth()->user();
					$isMinersPage = request()->routeIs('miners.*');
					$isAccountPage = request()->routeIs('account.*');
				@endphp
				<ul class="nav nav-pills me-auto">
					<li class="nav-item">
						<a @class(['nav-link', 'active' => $isMinersPage]) href="{{ route('miners.index') }}">Miners</a>
					</li>
					<li class="nav-item">
						<a @class(['nav-link', 'active' => $isAccountPage]) href="{{ route('account.show') }}">Account</a>
					</li>
				</ul>
				<div class="d-flex align-items-center gap-2 ms-auto mw-100">
					@if ($signedInUser->avatar_path)
						<img class="rounded-circle avatar-small" src="{{ route('account.avatar') }}" alt="">
					@endif
					<span class="navbar-text text-truncate user-name" title="{{ $signedInUser->name }}">{{ $signedInUser->name }}</span>
					<form method="POST" action="{{ route('logout') }}">
						@csrf
						<button type="submit" class="btn btn-outline-light btn-sm text-nowrap">Log out</button>
					</form>
				</div>
			@endauth
		</div>
	</nav>

	<main class="container pb-5">
		@if (session('status'))
			<div class="alert alert-success text-break" role="status">{{ session('status') }}</div>
		@endif
		@if (session('warning'))
			<div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
		@endif

		@yield('content')
	</main>
</body>
</html>
