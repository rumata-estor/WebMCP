# WebMCP security review — 2026-12-16

Original author: Alexander Palochkin (https://alex-palochkin.com/).
GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.

Status: development only. No public endpoint, response attestation plugin,
automatic browser registration or deployment exists. Successful packaging
does not establish security of a future public integration.

## Verified local regressions and mitigations

- Partial registration: abort owned registrations on failure; callbacks are
  inactive until registration completes and after disposal. Cancel running
  work and discard late results. Do not remove tools by name.
- Concurrent browser calls: one in-flight execution per registration.
  This is not a server-side rate limit.
- HTTP response ambiguity: reject cookies, auth challenges, partial content,
  private/public cache directives, nonzero Age and credential-dependent Vary;
  require no-store and the existing exact resource/context/probe markers.
  Headers alone cannot prove anonymous provenance.
- Explicit content exclusion: data-webmcp-exclude joins the existing hidden
  attributes. CSS-computed visibility is not implemented.
- Output allowlist: exact typed response fields for all six tools, bounded
  strings/arrays and untrusted:true; reject malformed outputs before handing
  them to the agent. No secret fields, raw objects or arbitrary JSON.

## Mandatory gates before public activation

P0: Prove fresh anonymous response provenance, including correct resource
identity, context, session isolation, cache bypass, and authorization on the
serving side. Test against the actual public routing and access model. Do
not trust headers provided by the caller or ordinary cached HTML.

P0: Resolve the synchronous same-site HTTP fan-out design. A request occupying
a PHP worker and making up to 20 child HTTP requests can exhaust workers.
Do not enable it until there is a bounded, independently provisioned
retrieval mechanism or another reviewed design. Enforce server-side global
and client quotas, concurrency, request sizes, total work budgets, and
backpressure; test load and cancellation. Browser throttling is insufficient.

P0: Define the content visibility contract. Public HTML is accessible even
when hidden by CSS; DOMDocument cannot prove rendered visibility. Do not
claim CSS-hidden content is excluded. Select a verified public-content
representation, minimize data, and test hidden markup, CSS and scripts.
Prompt injection can still occur in visible text.

P0: Validate all settings on the server, reject unknown/invalid entries,
deny system contexts and manager/session-dependent views. Derive context,
origin and URLs from trusted CMS configuration, not request headers.
No wildcard CORS, credentials forwarding or arbitrary URL input.

P0: Restrict tool registration to approved public pages and secure contexts.
Configure Permissions-Policy tools=() where WebMCP is unwanted, without
clobbering existing policies. No third-party or cross-origin exposure.
Same-origin compromised scripts remain a residual risk.

P1: Test real Chromium registration/abort semantics, duplicate names, route
changes, iframe policy, cancellation and output schemas. Log security
events without queries, content, credentials or sensitive headers. Review
MODX/PHP supported versions, pin build dependencies/actions and verify
download integrity. Exercise updates and uninstall.

## API sources reviewed 2026-12-16

- https://developer.chrome.com/docs/ai/webmcp/updates — Chrome 148
  registration AbortSignal, 151 asynchronous registration, 153 invocation
  AbortSignal, 159 outputSchema.
- https://webmachinelearning.github.io/webmcp/ — draft ToolManager
  registration options, same-origin defaults, untrusted output annotation,
  Permissions Policy, and residual injection risks.

Browser hints are not authorization. No assertion that all vulnerabilities
are closed. Do not ship or enable the public runtime with an open P0 gate.
