<?php

test('every page sends the security headers', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
        ->assertHeaderMissing('Strict-Transport-Security');

    $csp = (string) $response->headers->get('Content-Security-Policy');
    expect($csp)->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'")
        ->toContain("base-uri 'self'")
        ->toContain("form-action 'self'")
        ->not->toContain("'unsafe-eval'");
});

test('inline scripts carry the per-request nonce the policy allows; nothing else may run inline', function () {
    $response = $this->get('/');
    preg_match("/script-src [^;]*'nonce-([^']+)'/", (string) $response->headers->get('Content-Security-Policy'), $m);

    expect($m[1] ?? null)->not->toBeNull()
        ->and($response->getContent())->toContain('nonce="'.$m[1].'"')
        ->and((string) $response->headers->get('Content-Security-Policy'))->not->toMatch("/script-src[^;]*'unsafe-inline'/");

    $second = $this->get('/');
    preg_match("/'nonce-([^']+)'/", (string) $second->headers->get('Content-Security-Policy'), $n);
    expect($n[1])->not->toBe($m[1]);
});

test('live updates may connect to the Reverb server', function () {
    config(['broadcasting.connections.reverb.options.host' => 'ws.example.test', 'broadcasting.connections.reverb.options.port' => 443, 'broadcasting.connections.reverb.options.scheme' => 'https']);

    expect((string) $this->get('/')->headers->get('Content-Security-Policy'))->toContain('wss://ws.example.test:443');
});

test('HTTPS responses also pin HTTPS (HSTS)', function () {
    $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});
