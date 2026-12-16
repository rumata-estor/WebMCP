# Changelog

## 0.1.0-beta1 — development scaffold

- Shared source layout and dual-platform native transport build workflow.
- Packaging-only candidate; no WebMCP runtime or public tools yet.
- Correct test installer to assign the package signature explicitly, matching MODX MCP.
- Add the shared, inert browser adapter and six read-only tool contracts with English/Russian descriptions, explicit allowlist, validation and Node tests. No content endpoint is enabled.
- Track current WebMCP API draft and Chromium registration; add draft ToolManager adapter and server-side request/resource policy contract tests.
- Add bounded native MODX structural discovery and conservative ACL/ancestry/exclusion checks with disposable integration fixtures. No public endpoint.
- Escape structural query sort columns (including reserved context key), add query diagnostics, and introduce bounded HTML/plain-text and metadata extraction with fixture tests. No public endpoint.
- Add the internal six-tool dispatcher and bounded candidate pagination. Add integration fixtures for public provenance and denied resources. Isolate the unrestricted test context from default MODX ACL configuration.
- Add an unwired, fixed-origin anonymous HTTPS provider and response identity policy; support explicit anonymous context Load Only grants; improve isolated context fixture.
- Add the bilingual manager dashboard, native system settings, manager menu and platform controller overlay. Public runtime remains inactive.
- Use the stock web context for the initial integration suite; defer extra context creation and context ACL mutation tests.
- Harden registration rollback/cancellation, limit concurrent browser calls, enforce strict response schemas, reject ambiguous HTTP responses, and support explicit content exclusion. Record open public activation security gates.
- Harden anonymous response acceptance, browser registration lifetime and cancellation, and explicit HTML exclusions; add negative tests and document release-blocking security requirements.
- Extract CMS-independent core and browser runtime; introduce ContentCatalog adapter contract, standalone tests, bilingual architecture documentation and transport source integrity checks.
- Add strict independent configuration and catalog validation, server output policy, per-call cooperative work budgets and 45 security regression checks; include the fixed bootstrap in both transports.
