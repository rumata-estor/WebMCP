<?php
/**
 * WebMCP — CMS-independent core
 * Originally developed by Alexander Palochkin.
 * Copyright (c) 2026 Alexander Palochkin.
 * https://alex-palochkin.com/
 * GNU GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
namespace WebMCP;

/**
 * Trusted internal boundary, never supplied by a tool caller.
 *
 * Implementations must prove that the exact resource/context is accessible
 * anonymously and that HTML is the public representation (no authenticated
 * session, redirect, error page, private cache, or cross-origin response).
 * Return null if provenance or identity cannot be verified.
 * No production implementation is wired at this stage.
 */
interface PublicContentSource
{
    public function homeId(string $context): ?int;
    public function verifiedHtml(int $id, string $context): ?string;
}
