<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
	// The app ships no JavaScript, so scripts are blocked outright. data: covers the QR code and Bootstrap's icons.
	private const CONTENT_POLICY = "default-src 'self'; img-src 'self' data:; script-src 'none'; object-src 'none'; "
		."base-uri 'none'; form-action 'self'; frame-ancestors 'none'";

	public function handle(Request $request, Closure $next): Response
	{
		$response = $next($request);

		$response->headers->set('Content-Security-Policy', self::CONTENT_POLICY);
		$response->headers->set('X-Frame-Options', 'DENY');
		$response->headers->set('X-Content-Type-Options', 'nosniff');
		$response->headers->set('Referrer-Policy', 'same-origin');

		if ($request->isSecure())
		{
			$response->headers->set('Strict-Transport-Security', 'max-age=31536000');
		}

		// PHP adds this header itself and it names the exact version.
		if (! headers_sent())
		{
			header_remove('X-Powered-By');
		}

		return $response;
	}
}
