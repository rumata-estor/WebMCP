# WebMCP development rules

Original author: Alexander Palochkin (https://alex-palochkin.com/).
License: GPLv3 with the additional attribution term in ADDITIONAL-TERMS.md.

- Read these rules and DEVELOPMENT.md before making changes.
- An approved task defines the scope. Do not silently add functionality, dependencies, change the public contract, license, platform support, or architectural decisions. Stop and report material conflicts.
- One shared source tree for MODX Revolution 2.8.x and 3.x. Isolate real platform differences in adapters or build overlays. Do not duplicate domain logic.
- One release version, one build workflow, two native MODX transport packages. Use modPackageBuilder; no hand-made substitute ZIP.
- Never edit MODX core, production sites, existing site templates or third-party components as a development shortcut. Test only in disposable environments.
- First functional version: public text content, read-only, no forms, commerce, accounts, write operations, administrative MCP or external LLM.
- Fail closed: no unpublished, deleted, private, access-restricted, or unapproved context content; no arbitrary PHP, SQL, file access or agent-supplied execution. Validate permissions server-side. Do not treat cached or rendered data as authorization.
- Preserve original author attribution and license in source, transport metadata and manager legal notices.
- Keep PHP compatible with the supported platforms, use native MODX APIs, minimal dependencies, and localizable UI strings.
- Development branch and candidate builds first. Tests must cover each platform. Verify install, upgrade from previous actual release (when one exists), uninstall, permissions, and behavior. Preserve settings during updates. A lint-only or build-only success is not a functional release.
- Update tests, documentation and changelog with changes. Never publish a stable release or modify a published tag without explicit owner approval.
- Never claim unexecuted tests passed. Report commit, artifacts, platform versions, failures and limitations.
- Before browser API changes and each candidate release, check the official WebMCP draft and Chrome Developers API updates. Document checked date, API differences and supported registration paths; test changes before release. Browser annotations are hints, not authorization.
- Before public activation, close and independently verify every P0 security gate in SECURITY-REVIEW.md. Packaging success, mock API tests and browser-side limits are not substitutes for real authorization, load, privacy and browser tests.
- Public activation and release require all SECURITY.md release blockers to be resolved with reproducible negative tests. Never equate passing unit tests with complete security.
- Maintain a CMS-independent canonical core and browser runtime in packages/. CMS adapters must not duplicate domain logic or weaken trust boundaries. Test standalone operation and verify installed source hashes in both native transports. Document architecture in English and Russian.
