# WebMCP security policy

[Русская версия](SECURITY.ru.md)

Original author: Alexander Palochkin (https://alex-palochkin.com/).
GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.

## Release blockers

The public integration must remain disabled until all of the following are
implemented and verified in disposable MODX 2 and 3 environments:

- Independent anonymous authorization and response provenance, including
  context isolation, custom routing, resource groups and cache behaviour.
- No synchronous recursive HTTP fetching from the public tool endpoint.
  Use a bounded isolated content acquisition mechanism; do not exhaust the
  frontend PHP worker pool. Architecture requires review before activation.
- Server-side request size, rate, concurrency, time and database work budgets.
  Browser-side single-flight is not a server-side security control.
- Strict fail-closed configuration parsing and validated output contracts.
- Public-only registration; manager and restricted contexts must not expose
  tools. Verify applicable Permissions Policy and actual browser behaviour.
- Cancellation and registration lifecycle tested in real supported browsers.
- Visibility policy for CSS-hidden and dynamically rendered content.
  HTML extraction is not proof of visibility. Explicit exclusion markers
  are supplementary, not a substitute for authorization.
- Negative tests for session-dependent pages, stale responses, ACL changes,
  origin isolation, malformed payloads, and resource exhaustion.
- Safe security logging (no cookies, secrets or full content) and build
  dependency integrity checks.

Treat website content as untrusted data, never agent instructions.
No write operations, administrative tools, arbitrary URLs or code execution.

## Current development state

The HTTP response policy rejects ambiguous cache/session headers. The browser
adapter revokes its registration lifetime on failure, disables retained
callbacks, and serializes calls within one registration. These controls are
unit-tested with mocks, not certified against a real browser or live endpoint.
No public endpoint or automatic registration is enabled.

## Reporting

Use [GitHub private vulnerability reporting](https://github.com/rumata-estor/WebMCP/security/advisories/new). Reports in English or Russian are welcome.
Otherwise contact the maintainer using the private contact channel published
on the original author's website (https://alex-palochkin.com/). Do not post
exploitable details, secrets, or production data in a public issue. Include
the affected commit, expected security invariant and a minimal safe
reproduction using a disposable installation.

No production support or response-time SLA is promised during this preview.
