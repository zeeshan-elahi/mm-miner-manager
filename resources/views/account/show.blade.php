@extends('layouts.app')

@section('title', 'Account')

@section('content')
	<h1 class="h4 mb-3">Account</h1>

	<div class="row g-3">
		<div class="col-lg-6">
			<section class="card shadow-sm h-100 jump-target" id="profile-picture">
				<div class="card-header bg-white"><h2 class="h6 mb-0">Profile picture</h2></div>
				<div class="card-body">
					@if ($user->avatar_path)
						<img class="rounded-circle avatar-large mb-3" src="{{ route('account.avatar') }}" alt="Your profile picture">
					@endif
					<form method="POST" action="{{ route('account.avatar.update') }}" enctype="multipart/form-data">
						@csrf
						<x-field name="avatar" label="Choose a picture" type="file" bag="avatar"
							hint="JPG, PNG or WebP, up to 2 MB and 3000 pixels a side." accept="image/jpeg,image/png,image/webp" required />
						<button type="submit" class="btn btn-primary">Upload</button>
					</form>
				</div>
			</section>
		</div>

		<div class="col-lg-6">
			<section class="card shadow-sm h-100 jump-target" id="two-factor">
				<div class="card-header bg-white d-flex justify-content-between align-items-center">
					<h2 class="h6 mb-0">Two-factor login</h2>
					@if ($user->hasTwoFactorEnabled())
						<span class="badge text-bg-success">On</span>
					@else
						<span class="badge text-bg-secondary">Off</span>
					@endif
				</div>
				<div class="card-body">
					@if ($recoveryCodes !== [])
						<div class="alert alert-warning">
							<p>Two-factor login is on. Save these recovery codes now, they are not shown again.</p>
							<ul class="list-unstyled row row-cols-2 mb-0">
								@foreach ($recoveryCodes as $recoveryCode)
									<li class="col"><code class="user-select-all">{{ $recoveryCode }}</code></li>
								@endforeach
							</ul>
						</div>
					@endif

					@php
						$twoFactorErrors = $errors->getBag('two_factor');
					@endphp
					@if ($twoFactorErrors->has('code'))
						<div class="alert alert-danger" role="alert">{{ $twoFactorErrors->first('code') }}</div>
					@endif

					@if ($user->hasTwoFactorEnabled())
						<p>Logging in asks for a code from your authenticator app.</p>
						<form method="POST" action="{{ route('two-factor.destroy') }}">
							@csrf
							@method('DELETE')
							<x-field name="password" label="Your password" type="password" bag="two_factor" required autocomplete="current-password" />
							<button type="submit" class="btn btn-outline-danger">Turn off</button>
						</form>
					@elseif ($qrCode)
						<p>Scan this with your authenticator app, then enter the 6-digit code.</p>
						<img class="img-fluid border rounded p-2 mb-2" src="{{ $qrCode }}" alt="QR code for your authenticator app">
						<p class="small">Or type the key: <code class="user-select-all text-break">{{ $user->two_factor_secret }}</code></p>
						<form method="POST" action="{{ route('two-factor.confirm') }}">
							@csrf
							<x-field name="code" label="Code" required inputmode="numeric" autocomplete="one-time-code" />
							<button type="submit" class="btn btn-primary">Confirm</button>
						</form>
						<form method="POST" action="{{ route('two-factor.cancel') }}" class="mt-2">
							@csrf
							@method('DELETE')
							<button type="submit" class="btn btn-link p-0">Cancel setup</button>
						</form>
					@else
						<p>Add a code from an authenticator app to your login.</p>
						<form method="POST" action="{{ route('two-factor.store') }}">
							@csrf
							<x-field name="password" label="Your password" type="password" bag="two_factor" required autocomplete="current-password" />
							<button type="submit" class="btn btn-primary">Turn on</button>
						</form>
					@endif
				</div>
			</section>
		</div>
	</div>
@endsection
