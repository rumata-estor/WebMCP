# Developer preview — 0.1.0 development series

This is a source review snapshot, not an operational beta or a certified
WebMCP implementation. It contains an independent PHP core, a browser
adapter and native MODX integration scaffolding. Public routes and
automatic browser registration are deliberately not enabled.

## Reproduce the checks

Use a disposable local environment with PHP 7.4 or 8.2, mbstring, DOM/XML,
cURL, and Node.js 22. These PHP versions describe the current test matrix,
not a recommendation to deploy an unsupported PHP version.

```sh
php tests/standalone-core.php
php tests/core-security.php
php tests/request-policy.php
php tests/content-extractor.php
php tests/public-http-policy.php
php tests/lexicons.php
php tests/manager-dashboard.php
node --test tests/*.test.mjs
```

The native MODX workflow tests MODX 2.8.9 and 3.2.4 in disposable databases.
See DEVELOPMENT.md for the build mechanism. Candidate transport archives
are test artifacts, not supported installation releases.

## What is not verified

Real-browser conformance, complete anonymous provenance, cross-request
rate limiting and load behaviour, CSS-computed visibility, and safe
content acquisition are still release blockers. See SECURITY.md and
SECURITY-REVIEW.md for the current threat boundaries.

The public repository begins with a curated source snapshot of prior
private development. It does not purport to reproduce the internal Git
history. All original author attribution is retained.

Independent reviews and additional negative tests are welcome.
