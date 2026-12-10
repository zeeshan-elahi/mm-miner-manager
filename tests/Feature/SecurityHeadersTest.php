<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
	public function test_pages_refuse_framing_content_sniffing_and_scripts(): void
	{
		$loginUrl = route('login');

		$response = $this->get($loginUrl);

		$response->assertHeader('X-Frame-Options', 'DENY');
		$response->assertHeader('X-Content-Type-Options', 'nosniff');
		$response->assertHeader('Referrer-Policy', 'same-origin');
		$policy = $response->headers->get('Content-Security-Policy');
		$this->assertStringContainsString("script-src 'none'", $policy);
		$this->assertStringContainsString("frame-ancestors 'none'", $policy);
	}

	public function test_error_pages_carry_the_same_headers(): void
	{
		$response = $this->get('/no-such-page');

		$response->assertNotFound();
		$response->assertHeader('X-Frame-Options', 'DENY');
	}

	public function test_https_visitors_are_told_to_stay_on_https(): void
	{
		$secureUrl = 'https://localhost/login';

		$response = $this->get($secureUrl);

		$response->assertHeader('Strict-Transport-Security', 'max-age=31536000');
	}

	public function test_the_apps_error_pages_need_no_inline_styles(): void
	{
		foreach (['errors.419', 'errors.500', 'errors.503'] as $name)
		{
			$html = view($name)->render();

			$this->assertStringContainsString('Back to your miners', $html);
			$this->assertStringNotContainsString('<style', $html);
		}
	}
}
