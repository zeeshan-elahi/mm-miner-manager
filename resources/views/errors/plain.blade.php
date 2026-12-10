{{-- No session, user or database calls here: these pages must render when those are what failed. --}}
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>{{ $heading }} · Miner Manager</title>
	<link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
	<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
	<main class="container py-5">
		<div class="card shadow-sm mx-auto auth-card">
			<div class="card-body p-4 text-center">
				<h1 class="h4 mb-3">{{ $heading }}</h1>
				<p>{{ $message }}</p>
				<a class="btn btn-primary" href="{{ url('/miners') }}">Back to your miners</a>
			</div>
		</div>
	</main>
</body>
</html>
