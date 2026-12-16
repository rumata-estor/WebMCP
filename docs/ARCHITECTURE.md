# WebMCP — portable reference architecture

Original author: Alexander Palochkin (https://alex-palochkin.com/).
Copyright (c) 2026 Alexander Palochkin.
Original repository: https://github.com/rumata-estor/WebMCP
GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.

Status: development architecture, not a certified implementation or an
official W3C reference implementation.

## Layers

- packages/browser: CMS-neutral browser adapter, six content tool contracts,
  input/output validation, registration lifetime and cancellation.
- packages/core: CMS-neutral PHP dispatcher, policy, content extraction and
  independent content catalog / public source interfaces.
- core/components/webmcp: MODX discovery, repository, manager controller and
  native RU/EN lexicons. MODX 2/3 differences are confined to adapters and
  build overlays.
- _build: native package assembly. The same core and browser runtime are
  copied from canonical sources into both transports. Installed source
  hashes are checked against the canonical source.

## Trust boundaries

A tool invocation is untrusted. Context selection is supplied by trusted
platform routing, not by an agent. The platform catalog returns fresh
structural authorization facts or null. The public source independently
establishes anonymous provenance or returns null. Neither a catalog entry,
HTTP marker nor a cached page alone establishes authorization.

The dispatcher requires both checks and rechecks the catalog after reading.
The browser accepts only the defined output contracts. Content is data,
not instructions. No tools mutate the site or accept arbitrary URLs.

The two interfaces are internal development contracts, not stable public
APIs. A new platform must implement and test the same access invariants;
implementing the interface alone is not evidence of security.

## Security gates

No public endpoint or automatic registration is enabled. See SECURITY.md
and SECURITY-REVIEW.md. In particular, synchronous same-site HTTP fan-out
is not an acceptable production data source for the public dispatcher.
A bounded isolated acquisition mechanism and explicit revocation/freshness
policy must be reviewed before activation.

## Verification

Run php tests/standalone-core.php without MODX to exercise all six tools
using synthetic trusted adapters and denial cases. Run the existing
browser, extraction, HTTP policy and request policy tests independently.
Both MODX transports run native integration and lifecycle checks in CI.
Real-browser and end-to-end authorization tests remain release blockers.

The dispatcher independently validates catalog records and all output fields.
Per-invocation limits bound adapter calls (64), cumulative HTML (8 MiB) and
cooperative elapsed time (5 s). These are not global quotas or hard timeouts.
Configuration parsing fails closed on malformed settings. The public route
and settings-to-runtime wiring remain unimplemented.
