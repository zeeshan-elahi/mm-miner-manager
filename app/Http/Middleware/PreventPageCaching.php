<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventPageCaching
{
	// Without this the Back button shows a signed-in page again after logout.
	public function handle(Request $request, Closure $next): Response
	{
		$response = $next($request);
		$response->headers->set('Cache-Control', 'no-store, private');

		return $response;
	}
}
