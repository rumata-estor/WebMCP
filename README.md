# WebMCP

English | [Русский](README.ru.md)

CMS-independent WebMCP core for structured, read-only access to public website content by browser-based AI agents. MODX Revolution is the first platform adapter.

**Status: Developer Preview — source review only.** The independent core and MODX adapter are under active development. No functional beta or production-supported release is available. Public tool registration and the public endpoint are intentionally disabled.

See [reproducible checks and known limitations](docs/DEVELOPER-PREVIEW.md), [security policy](SECURITY.md), and [contributing](CONTRIBUTING.md) / [участие в разработке](CONTRIBUTING.ru.md). Independent technical review is welcome.

## Join the community

We welcome independent reviews, bug reports, proposals and pull requests in English or Russian.

- [Known issues and roadmap](https://github.com/rumata-estor/WebMCP/issues)
- [Report a bug or propose an improvement](https://github.com/rumata-estor/WebMCP/issues/new/choose)
- [Discussions](https://github.com/rumata-estor/WebMCP/discussions)
- [Pull requests](https://github.com/rumata-estor/WebMCP/pulls)
- [Contribution guide](CONTRIBUTING.md)

Please report potentially exploitable vulnerabilities [privately](https://github.com/rumata-estor/WebMCP/security/advisories/new), not in public issues.

## Original author

Originally developed by [Alexander Palochkin](https://alex-palochkin.com/).

Copyright (c) 2026 Alexander Palochkin.

Original repository: https://github.com/rumata-estor/WebMCP

## License

GNU General Public License, version 3, with an additional author attribution requirement under Section 7(b).

See [LICENSE](LICENSE) for the unmodified GNU GPLv3 text and [ADDITIONAL-TERMS.md](ADDITIONAL-TERMS.md) for the applicable additional term.

### Source-code attribution

When distributing WebMCP or derivative works containing its covered source code, the original author attribution must be preserved as specified in ADDITIONAL-TERMS.md, including when a derivative project is renamed. Subsequent contributors may add their own attribution.

Use the following header in original WebMCP source files, adapted to the comment syntax of the language:

```php
/**
 * WebMCP for MODX Revolution
 *
 * Originally developed by Alexander Palochkin.
 * Copyright (c) 2026 Alexander Palochkin.
 *
 * https://alex-palochkin.com/
 * https://github.com/rumata-estor/WebMCP
 *
 * Licensed under GNU GPLv3 with mandatory
 * author attribution under Section 7(b).
 *
 * See LICENSE and ADDITIONAL-TERMS.md.
 */
```

## Development

One shared CMS-independent core and browser runtime are used by both MODX Revolution 2.8.x and 3.x transports. See [architecture (English)](docs/ARCHITECTURE.md) and [архитектура (русский)](docs/ARCHITECTURE.ru.md). See [DEVELOPMENT.md](DEVELOPMENT.md) and [AGENTS.md](AGENTS.md). A single GitHub Actions workflow builds both native transport candidates. Initial candidates are packaging-only, not functional releases.
