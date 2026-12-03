# Security Findings

## SEC-001 — Vulnerable locked PHP dependencies

- **Severity:** High
- **Classification:** Confirmed defect; environment-dependent exploitability
- **Affected module:** Framework routing/HTTP handling, SMTP email, optional WebAuthn dependencies
- **Current implementation:** Composer audit reports 13 advisories affecting five locked packages: `symfony/http-kernel` 8.1.11, `symfony/mailer` 8.1.10, `symfony/routing` 8.1.11, `symfony/serializer` 8.1.11, and `web-auth/webauthn-lib` 5.3.12.
- **Expected behavior:** Production dependencies must be on advisory-free supported patch releases before public deployment.
- **Evidence:** `composer audit --locked`; `composer show ... --locked`. Mailer advisories include CVE-2026-133751 and CVE-2026-133755 affecting STARTTLS integrity. Routing/HTTP advisories affect host-derived URL generation. Six WebAuthn advisories are present, although passkeys are not enabled in `config/fortify.php`.
- **Affected files:** `composer.lock`; `config/mail.php`; `config/fortify.php`
- **Reproduction:** Run `C:\xampp\php\php.exe .tools\composer.phar audit --locked --no-interaction`.
- **Business/security impact:** A network attacker may weaken SMTP transport protections; vulnerable framework URL-generation behavior may produce attacker-controlled absolute URLs under applicable request/proxy conditions. Unused WebAuthn code lowers current exposure but does not remove supply-chain risk.
- **Remediation:** In a separately authorized change, update Laravel/Symfony/WebAuthn to compatible patched releases, review lockfile changes, then rerun the full suite and SMTP/link-generation tests.
- **Complexity:** Medium
- **Verification:** Composer audit returns no applicable production advisories and all focused/full tests pass.
- **Confidence:** High

## SEC-002 — Missing browser security policy headers on the public endpoint

- **Severity:** Medium
- **Classification:** Confirmed defense-in-depth gap
- **Affected module:** Global HTTP response security
- **Current implementation:** `WorkspaceSecurityHeaders` sets nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy, and no-store, but no global CSP or HSTS. The public Cloudflare login response also lacks CSP, HSTS, COOP, and CORP.
- **Expected behavior:** A public production deployment should introduce a tested CSP and staged HSTS, with isolation headers selected from actual integration requirements.
- **Evidence:** `app/Http/Middleware/WorkspaceSecurityHeaders.php:32-37`; direct HTTPS header probe of the current public login on 2026-12-02.
- **Reproduction:** Request `/login` and inspect response headers.
- **Impact:** Reduced protection against script injection, downgrade on a future custom domain, and cross-origin data leaks. Existing Blade escaping and XFO remain positive controls.
- **Remediation:** Inventory inline scripts/styles and third-party origins, deploy CSP Report-Only first, then enforce a nonce/hash policy. Stage HSTS only on a stable HTTPS domain after validating subdomains. Evaluate COOP/CORP separately.
- **Complexity:** Medium to High
- **Verification:** Automated header tests plus report-only telemetry show no legitimate violations before enforcement.
- **Confidence:** High

## AUTH-001 — No MFA for privileged HR accounts

- **Severity:** Medium
- **Classification:** Improvement opportunity / production security requirement requiring company decision
- **Affected module:** Administrative authentication
- **Current implementation:** Fortify enables password updates and conditional reset only. Two-factor authentication and passkeys are not enabled.
- **Expected behavior:** Internet-accessible HR administrators handling GPS, photos, leave documents, and account administration should have a phishing-resistant or TOTP second factor based on approved policy.
- **Evidence:** `config/fortify.php`; `app/Providers/FortifyServiceProvider.php`
- **Impact:** One compromised HR password grants broad administrative access.
- **Remediation:** Decide the company MFA policy, then implement Fortify 2FA or passkeys with recovery, enrollment, reset, and administrative support controls. Resolve dependency advisories before enabling passkeys.
- **Complexity:** High
- **Verification:** Privileged-login tests cover enrollment, challenge, recovery, reset, throttling, and disabled-account behavior.
- **Confidence:** High that MFA is absent; policy requirement remains for company approval.

## Confirmed strengths

- Login throttling combines normalized account and IP keys.
- Sessions rotate on login; logout invalidates the session and regenerates CSRF state.
- Deactivated accounts are rejected and existing sessions are version-invalidated.
- Registration is disabled; invitation tokens are random, hashed, expiring, single-use, and not written to audit logs.
- Sensitive attendance and leave files use private disks and application encryption; download routes include authorization checks and no-store/nosniff controls.
- Attendance submission uses server timestamps, capture/session binding, idempotency fingerprints, row locks, and transactional cleanup.
