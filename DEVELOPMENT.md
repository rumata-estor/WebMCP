# Development and build architecture

The project follows the dual-platform build approach of rumata-estor/modx3-mcp. The component has a shared core and assets, with platform-specific bootstrap/build adapters under _build/platform. MODX 2 and MODX 3 receive distinct transport signatures but share the webmcp namespace. Install only the matching package on each site.

Version and release suffix are set once in _build/build.config.php.

## Build both platforms

Run the GitHub Actions workflow **Build transport candidates** on the development branch (manual dispatch or push). The matrix provisions separate disposable MODX 2.8.9 / PHP 7.4 and MODX 3.2.4 / PHP 8.2 environments and calls the same builder with a platform argument. Both jobs must pass before a combined artifact is produced. No production credentials or deployment are involved.

The initial artifact is a packaging-only scaffold, not a functional WebMCP release. It installs only its own namespace and component files, and does not expose a public endpoint, register browser tools or change templates. Lifecycle checks verify install and uninstall. Upgrade tests are required when a previous functional package exists.

For manual builds on disposable installations:
- Set MODX_CONFIG_CORE to the test installation's config.core.php and MODX_DOCUMENT_ROOT to its web root.
- Set WEBMCP_PLATFORM to modx2 or modx3.
- Run php _build/build.transport.php.

The builder stages license and documentation in an isolated temporary directory and creates a native transport under the test installation's core/packages. The workflow collects both verified ZIPs and SHA256SUMS in a combined artifact. Release publication is a separate approved step; no automatic public releases.

## Boundaries

Shared runtime code must remain platform-neutral, with CMS-specific differences behind adapters. No public API is implemented at this stage. Future public content tools require explicit access checks in the current context and tests for restricted resources, multilingual contexts, and disabled/unsupported browsers. See AGENTS.md.


## Browser adapter (development only)

The shared assets module js/runtime.mjs defines the six approved read-only
content tools, localized English/Russian descriptions, strict input schemas,
an explicit enable/allowlist gate, and cancellation forwarding. It uses
document.modelContext.registerTool via the caller-supplied browser context
(see https://developer.chrome.com/docs/ai/webmcp/updates). It is inert on
installation: there is no automatic script injection, public endpoint or
data executor yet.

Run node --test tests/*.test.mjs. These contract tests use a mock browser API;
they do not constitute a real Chromium or MODX permissions test. A future
server integration must validate arguments again and independently enforce
anonymous context and resource access. No user-supplied URL or context
selection is accepted in the browser contract.

## API review and server boundary (2026-12-16)

Reviewed Chrome Developers https://developer.chrome.com/docs/ai/webmcp/updates
and the current draft https://webmachinelearning.github.io/webmcp/.
The Chromium registration API remains supported; the newer draft separates
registration into window.toolManager with nested naturalLanguageProperties
and required outputSchema. A feature-detected adapter supports both shapes
in mock tests; no real-browser compatibility has yet been verified.
Content results are marked untrusted; no cross-origin exposure is requested.

RequestPolicy independently validates the six tool names, enabled state,
context allowlist, tool allowlist and argument bounds. Its resource gate
requires explicit trusted anonymous access, publication, ancestry and
exclusion facts. These are unit-level contracts, not actual MODX permission
checks. The MODX repository/anonymous authorization adapter and public
content extraction must be implemented and integration-tested before any
endpoint or plugin is enabled. No public route exists yet.

## Content discovery (internal only)

The MODX adapter uses native xPDO queries and bounded structural scans (100
candidates per batch). It does not retrieve raw content. Discovery accepts
only explicitly approved context keys and ordinary HTML documents; it rejects
unpublished/deleted/scheduled/expired resources, missing or cyclic ancestry,
excluded templates/sections, cross-context parents, attachment content and
any resource-group membership or direct resource ACL. Context ACLs require an
explicit anonymous load grant. Unknown or
failed queries stop processing. Hidden-menu and searchable flags are exposed
only internally for later tool-specific filtering.

This deliberately excludes even publicly accessible ACL-managed resources;
contexts with explicit anonymous load grants are handled separately.
It is not a full anonymous authorization or HTTP visibility proof: custom
routing, plugins, and conditional rendered content still require a separately
verified public-content boundary. No endpoint or injection is enabled.

CI runs tests/discovery.integration.php against disposable native MODX
databases. Fixtures are never created on production.

## Content extraction (internal only)

ContentExtractor consumes an already obtained UTF-8 public HTML document
(up to 2 MiB). It prefers main, then article, then body with structural
navigation/header/footer removal. It strips script/style/template/form and
explicitly hidden elements and outputs bounded plain text plus an allowlist
of metadata fields. JSON-LD extraction is limited to types and selected
article attribution/date fields. It performs no HTTP requests and never
executes MODX tags or JavaScript. No raw HTML, JSON-LD, TV values, cookies,
or internal MODX objects are returned.

This is not a browser visibility engine: external CSS, client-side rendering,
and conditional/session-dependent content are not verified. The caller must
establish anonymous public provenance and enforce resource access separately.
Output is untrusted data. No endpoint, fetching, caching or registration is
enabled by this module.

## Internal tool dispatcher

ContentTools combines RequestPolicy, discovery and extraction for the six
approved operations. PublicContentSource is an internal trusted interface,
with an unwired anonymous HTTPS implementation. Only explicitly verified anonymous
HTML may enter the extractor; null provenance fails closed. Structural
permissions are checked before and after retrieval. Hidden-menu resources
are excluded by default; search honors the searchable flag. List and search
pagination scans at most the requested 1–20 candidates per window, so a
window can be empty even when next_offset is non-null. Search is literal,
case-insensitive substring matching within bounded candidate windows, not
a global relevance-ranked index. Fixture tests use a mock public HTML source
with real MODX structural checks. There is still no public route or script
injection. A real anonymous content provider and its security tests are
required before activation.

## Anonymous HTTP provider (not activated)

AnonymousHttpSource implements the internal source contract using an explicitly
approved HTTPS origin per context and a trusted CMS-generated URL. It never
forwards cookies, credentials, the incoming Host header or arbitrary URLs.
It rejects redirects, non-200 responses, wrong resource/context, non-HTML,
invalid/oversized payloads, private/special IPv4 addresses and mixed DNS
answers. cURL pins a validated public IPv4 to the approved TLS hostname,
disables proxies and enforces transfer size/time limits. IPv6-only and
private-network installations are not supported by this provider.

The future MODX response plugin must echo a fresh unpredictable probe token
and exact resource/context/anonymous markers only for actual authorized
anonymous public responses. Missing or duplicate markers fail closed.
This is not yet a complete end-to-end access proof: the response plugin,
trusted URL resolver/configuration, real HTTP integration/security tests
and public request boundary remain to be implemented. No network request
is triggered by installation or normal page rendering.

Context ACL handling now admits an explicit native anonymous load grant
(principal 0, modUserGroup, valid policy data), while still denying ACL-managed
contexts without such a grant and all grouped/direct-ACL resources. The
disposable integration test covers the new rule; it does not change site ACLs.

## Manager dashboard (development)

The manager page is guarded by the MODX settings permission. English and
Russian strings are stored in the native default lexicon topic (including
setting names and descriptions); all displayed setting
values and discovered context names are HTML-escaped. The same dashboard
is shared between platforms; only the manager controller import differs.
Six native system settings are installed with preserve-on-upgrade behavior.
Editing currently uses the standard MODX System Settings page (webmcp
namespace), rather than a custom save processor. The dashboard reports
configuration readiness only, not a live content test. Navigation sections
are anchors, not interactive tabs yet. The public integration remains
inactive regardless of the enabled preference until the response plugin
and runtime are implemented and verified.

The initial integration suite uses the standard web context from a clean MODX installation. Additional context creation and context ACL mutation scenarios are deferred to a separate extended suite. Existing access checks remain in force.

## Security hardening

See SECURITY-REVIEW.md for confirmed regressions, mitigations and mandatory
public activation gates. Registration uses owner-scoped AbortSignal and
validates each output against the six allowlisted contracts. The HTTP probe
requires no-store and rejects ambiguous credential/cache response signals.
These changes do not establish end-to-end security; public integration
remains disabled.

## Security hardening (2026-12-16)

See SECURITY.md for mandatory release blockers. Response markers alone are
not proof of anonymous provenance. HTTP response acceptance additionally
requires no-store and rejects cookies, private/public cache directives,
nonzero Age, authentication-sensitive Vary and unexpected content encoding.
This intentionally rejects some otherwise public pages. Browser registration
has a shared abort lifetime, fails closed on partial registration and
allows one active invocation per registration. Actual removal semantics
still require Chromium/draft API verification in real browsers.
The extractor supports data-webmcp-exclude; CSS visibility remains unresolved.

## Independent core

Canonical sources now live in packages/core and packages/browser. MODX ContentDiscovery implements ContentCatalog; ContentTools has no concrete MODX dependency. Tests exercise all six tools without loading MODX. Both transports stage the same source files and verify installed SHA-256 hashes. See docs/ARCHITECTURE.md and docs/ARCHITECTURE.ru.md. The contracts are internal and public activation remains blocked.

## Independent core security contracts

Configuration::parse validates all six settings as an all-or-nothing operation.
Invalid boolean encodings, unknown tools, system contexts, malformed lists,
duplicates and invalid exclusion IDs are denied. ContentTools validates the
typed scope again, and checks catalog records, parent identity, uniqueness,
batch size and cursor progression before using them. A fresh catalog entry
must match the window entry before retrieval, and is rechecked afterwards.
OutputPolicy independently checks exact server response keys, types, UTF-8
and sizes for all six tools; browser validation remains independent.

WorkBudget is reset on each dispatch: 64 adapter calls, 8 MiB cumulative HTML,
and a cooperative five-second monotonic deadline. These limits are deliberately
conservative development defaults. Exceeding any budget fails the entire
invocation rather than returning an apparently complete partial result.
This is not a hard execution timeout, database query limit, or distributed
rate/concurrency limit. A blocked adapter may exceed the deadline before the
next checkpoint. A public endpoint must enforce those additional constraints.
The settings parser is available but is not yet wired to a public endpoint.
No synchronous HTTP provider is activated.
