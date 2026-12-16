# Contributing to WebMCP

Original author: Alexander Palochkin (https://alex-palochkin.com/).
See LICENSE and ADDITIONAL-TERMS.md for licensing and attribution.

WebMCP is a developer preview of a CMS-independent public-content tool
architecture, with MODX Revolution as the first adapter. We welcome
independent review, especially of trust boundaries and browser compatibility.

## Where help is most useful

- Browser conformance: verify the current WebMCP draft and actual Chromium
  registration, cancellation, output schemas and permissions policy.
- Security: review anonymous access, content provenance, cache isolation,
  prompt injection, request budgets and resource exhaustion.
- Platform adapters: propose an adapter for another CMS without duplicating
  domain logic or weakening access controls.
- Testing: add reproducible negative cases using synthetic or disposable sites.
- Documentation: improve the English and Russian technical explanations.

## Workflow

Open an issue describing the problem, expected behaviour and a reproducible
test before substantial changes. Keep changes scoped; add tests and update
documentation. Preserve the independent core and original author notices.
Contributions are made under the project's GPLv3 and additional attribution
terms. Do not include production data, credentials or private logs.

Run the standalone checks in docs/DEVELOPER-PREVIEW.md. Both MODX transport
builds must pass. No public activation or functional release while security
gates remain open. See SECURITY.md and SECURITY-REVIEW.md.

For suspected exploitable vulnerabilities, use the private reporting route
in SECURITY.md rather than publishing exploit details in an issue.

English and Russian are both welcome. Submit fixes from a fork via a pull request targeting main.
