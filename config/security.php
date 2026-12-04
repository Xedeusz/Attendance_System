<?php

$origin = static function (?string $url): ?string {
    if (! $url) {
        return null;
    }

    $scheme = parse_url($url, PHP_URL_SCHEME);
    $host = parse_url($url, PHP_URL_HOST);
    $port = parse_url($url, PHP_URL_PORT);

    if (! is_string($scheme) || ! is_string($host)) {
        return null;
    }

    return $scheme.'://'.$host.($port ? ':'.$port : '');
};

$reverbScheme = env('REVERB_PUBLIC_SCHEME', env('REVERB_SCHEME', 'http')) === 'https' ? 'wss' : 'ws';
$reverbHost = env('REVERB_PUBLIC_HOST', env('REVERB_HOST', '127.0.0.1'));
$reverbPort = (int) env('REVERB_PUBLIC_PORT', env('REVERB_PORT', 8080));
$reverbOrigin = $reverbHost
    ? $reverbScheme.'://'.$reverbHost.(in_array($reverbPort, [80, 443], true) ? '' : ':'.$reverbPort)
    : null;

return [
    'csp' => [
        'report_only' => (bool) env('SECURITY_CSP_REPORT_ONLY', false),
        'enforce' => (bool) env('SECURITY_CSP_ENFORCE', false),
        'report_endpoint' => env('SECURITY_CSP_REPORT_ENDPOINT'),
        'img_sources' => array_values(array_filter([
            "'self'",
            'data:',
            'blob:',
            $origin(env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png')),
        ])),
        'connect_sources' => array_values(array_filter([
            "'self'",
            $origin(env('PHOTON_BASE_URL', 'https://photon.komoot.io')),
            $reverbOrigin,
        ])),
    ],
    'hsts' => [
        'enabled' => (bool) env('SECURITY_HSTS_ENABLED', false),
        'max_age' => max(0, (int) env('SECURITY_HSTS_MAX_AGE', 300)),
        'include_subdomains' => (bool) env('SECURITY_HSTS_INCLUDE_SUBDOMAINS', false),
        'preload' => (bool) env('SECURITY_HSTS_PRELOAD', false),
    ],
];
