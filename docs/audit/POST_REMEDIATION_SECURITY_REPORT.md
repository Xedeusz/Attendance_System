# Post-Remediation Security Report

Date: 2026-12-04 (Asia/Singapore)

## Security outcome

The application dependency finding is verified resolved and no authorization, geofence, camera, server-time, Supervisor-approval, or private-file control was removed. Browser security hardening is implemented and covered by automated tests, but production enforcement remains intentionally staged pending a stable HTTPS hostname and report telemetry. Privileged MFA remains a policy-dependent improvement opportunity.

## Finding disposition

| Finding | Status | Evidence | Residual risk / action |
|---|---|---|---|
| SEC-001 — Vulnerable locked PHP dependencies | Verified Resolved | Eight targeted patch updates; strict manifest validation; locked Composer audit returned zero advisories; full regressions passed. | Continue patch cadence and audit before every release. |
| SEC-002 — Missing browser security policy headers | Partially Resolved | Middleware and tests cover CSP Report-Only, optional report endpoint, COOP, CORP, strict referrer policy, existing permissions policies, and secure-production-only HSTS. | Collect CSP reports before enforcement; validate every subdomain before enabling HSTS/includeSubDomains/preload. |
| OPS-003 — Temporary local-mode Quick Tunnel | Partially Resolved | No active `cloudflared` process was observed; local debug is false; production example, stable-host Nginx, and named-tunnel templates exist. | Authorized operator must establish stable DNS/TLS and retire any temporary tunnel. |
| AUTH-001 — No privileged MFA | Deferred — Company Approval Required | Authentication behavior was deliberately unchanged. | Approve role scope, enrollment, challenge/recovery, administrative reset, support, and rollout policy. |

## Implemented browser controls

- Default CSP is staged in Report-Only and excludes `unsafe-inline` and `unsafe-eval` from script policy.
- Explicit source lists cover same-origin assets, OpenStreetMap tiles, Photon geocoding, and configured Reverb connections.
- Existing route-specific frame and camera/geolocation requirements remain supported.
- `Cross-Origin-Opener-Policy: same-origin-allow-popups`, `Cross-Origin-Resource-Policy: same-origin`, and `Referrer-Policy: strict-origin-when-cross-origin` are applied.
- HSTS is emitted only when the application is in production, the request is secure, and HSTS is explicitly enabled. The production template starts disabled with a short staged max-age.
- A configured CSP reporting endpoint must be HTTPS and is rejected from the policy if unsafe.

Focused header/integration coverage passed within the 408-test PHPUnit suite, including authentication, attendance security, and official leave forms. Production CSP telemetry was unavailable; therefore enforcement is not claimed.

## Confidentiality and authorization preservation

Private attendance photographs, leave documents, signatures, and generated evidence remain on private disks behind authorized routes. The Playwright harness redirects private paths to a disposable sandbox. Role boundaries for HR, Supervisor, and Employee remain under existing middleware/policies, and the complete automated suites passed.

No secrets or employee records were placed in documentation. Production example files contain placeholders only. No real records were queried for reporting, backfilled, reset, or deleted.

## Remaining security work

1. Deploy first to approved staging behind the stable hostname and inspect CSP reports for camera, maps, WebSockets, PDFs, and same-origin previews.
2. Enforce CSP only after legitimate violations are resolved; retain a rollback switch.
3. Enable HSTS only after HTTPS and every included subdomain are verified; do not request preload prematurely.
4. Establish privileged MFA after company approval and dependency/security review.
5. Validate trusted proxy/host settings and Cloudflare source restrictions on the production network.
6. Complete off-host recovery proof; loss of private evidence or `APP_KEY` remains a material operational security risk until then.

## Conclusion

Application-level security is materially improved and the locked dependency set is advisory-free. Overall production security remains **not approved** because stable-host validation, CSP telemetry/enforcement, HSTS rollout, MFA policy, off-host recovery, infrastructure verification, and operational ownership are still external requirements.
