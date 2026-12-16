<?php
/** Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
namespace WebMCP;

// Fixed class list, no request-controlled path, no CMS or network bootstrap.
foreach (['ContentCatalog','PublicContentSource','RequestPolicy','Configuration','OutputPolicy','WorkBudget','ContentExtractor',
    'PublicHttpPolicy','AnonymousHttpSource','ContentTools'] as $name) {
    require_once __DIR__.'/src/'.$name.'.php';
}
