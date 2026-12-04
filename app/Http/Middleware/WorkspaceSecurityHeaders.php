<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class WorkspaceSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('POST') && $request->routeIs('password.email', 'password.update', 'password.confirm.store')) {
            $key = 'recovery:'.hash('sha256', (string) $request->ip());
            if (RateLimiter::tooManyAttempts($key, 5)) {
                abort(429, 'Please wait before trying password recovery again.');
            }
            RateLimiter::hit($key, 60);
        }
        $response = $next($request);
        if ($request->header('X-Workspace-Sync') === '1' || $request->routeIs('realtime.state') || $request->is('broadcasting/auth')) {
            $request->session()->reflash();
        }
        if ($request->header('X-Workspace-Sync') === '1' && $response->isSuccessful() && is_string($response->getContent())) {
            $parts = explode('<!--workspace:start-->', $response->getContent(), 2);
            if (count($parts) === 2) {
                $response->setContent(explode('<!--workspace:end-->', $parts[1], 2)[0]);
                $response->headers->remove('Content-Length');
            }
        }
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', $request->routeIs('supervisor.leave.form') ? 'SAMEORIGIN' : 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        $capturePage = $request->routeIs('employee.attendance');
        $response->headers->set('Permissions-Policy', $capturePage ? 'camera=(self), microphone=(), geolocation=(self)' : 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Cache-Control', 'no-store, private');
        $this->applyContentSecurityPolicy($request, $response);
        $this->applyStrictTransportSecurity($request, $response);

        return $response;
    }

    private function applyContentSecurityPolicy(Request $request, Response $response): void
    {
        $reportOnly = (bool) config('security.csp.report_only');
        $enforce = (bool) config('security.csp.enforce');
        if (! $reportOnly && ! $enforce) {
            return;
        }

        $frameAncestors = $request->routeIs('supervisor.leave.form') ? "'self'" : "'none'";
        $directives = [
            "default-src 'self'",
            "script-src 'self' 'report-sample'",
            "style-src 'self' 'report-sample'",
            'img-src '.implode(' ', config('security.csp.img_sources', ["'self'"])),
            'connect-src '.implode(' ', config('security.csp.connect_sources', ["'self'"])),
            "font-src 'self' data:",
            "media-src 'self' blob:",
            "worker-src 'self' blob:",
            "frame-src 'self' blob:",
            "manifest-src 'self'",
            "object-src 'none'",
            "base-uri 'none'",
            "form-action 'self'",
            'frame-ancestors '.$frameAncestors,
        ];

        $reportEndpoint = config('security.csp.report_endpoint');
        if ($this->isValidReportEndpoint($reportEndpoint)) {
            $response->headers->set('Reporting-Endpoints', 'csp="'.$reportEndpoint.'"');
            $directives[] = 'report-to csp';
        }

        $policy = implode('; ', $directives);
        if ($reportOnly) {
            $response->headers->set('Content-Security-Policy-Report-Only', $policy);
        }
        if ($enforce && ! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', $policy);
        }
    }

    private function applyStrictTransportSecurity(Request $request, Response $response): void
    {
        if (! app()->isProduction() || ! $request->isSecure() || ! config('security.hsts.enabled')) {
            return;
        }

        $directives = ['max-age='.(int) config('security.hsts.max_age', 300)];
        if (config('security.hsts.include_subdomains')) {
            $directives[] = 'includeSubDomains';
        }
        if (config('security.hsts.preload')) {
            $directives[] = 'preload';
        }

        $response->headers->set('Strict-Transport-Security', implode('; ', $directives));
    }

    private function isValidReportEndpoint(mixed $endpoint): bool
    {
        return is_string($endpoint)
            && filter_var($endpoint, FILTER_VALIDATE_URL) !== false
            && parse_url($endpoint, PHP_URL_SCHEME) === 'https'
            && preg_match('/[\r\n"]/', $endpoint) === 0;
    }
}
