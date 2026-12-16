<?php
/**
 * WebMCP — originally developed by Alexander Palochkin.
 * Copyright (c) 2026 Alexander Palochkin.
 * https://alex-palochkin.com/
 * https://github.com/rumata-estor/WebMCP
 * GNU GPLv3 with Section 7(b) attribution.
 * See LICENSE and ADDITIONAL-TERMS.md.
 */
namespace WebMCP;

/**
 * Trusted platform adapter, never constructed from request input.
 * Return null on denial or uncertainty. Structural metadata is not
 * proof of public HTML provenance; PublicContentSource is independent.
 */
interface ContentCatalog
{
    /** Return id, parent_id, template_id, hidden_from_menu, searchable or null. */
    public function inspect(int $id, string $context): ?array;

    /** Return items (at most limit) and next_offset (integer or null). */
    public function window(string $context, int $offset, int $limit, ?int $parent = null): array;
}
