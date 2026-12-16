<?php
/**
 * WebMCP — CMS-independent core
 * Originally developed by Alexander Palochkin.
 * Copyright (c) 2026 Alexander Palochkin.
 * https://alex-palochkin.com/
 * GNU GPLv3 with Section 7(b) attribution.
 * See LICENSE and ADDITIONAL-TERMS.md.
 */
namespace WebMCP;

/**
 * Extracts bounded plain text from already-obtained anonymous public HTML.
 * Does not fetch, render, run scripts, resolve external entities or authorize
 * resources. The caller must independently verify public access and provenance.
 */
final class ContentExtractor
{
    private const MAX_HTML_BYTES = 2097152;
    private const MAX_TEXT_CHARS = 24000;

    public function extract(string $html): array
    {
        if ($html === '' || strlen($html) > self::MAX_HTML_BYTES || !mb_check_encoding($html, 'UTF-8')) {
            throw new \InvalidArgumentException('Invalid HTML input');
        }
        // Never expand entities or load external DTDs. Prefix encoding for
        // legacy libxml HTML parser; input contract requires UTF-8.
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            if (!$doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                throw new \RuntimeException('HTML parsing failed');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $xp = new \DOMXPath($doc);
        $metadata = [
            'title' => $this->clean($this->first($xp, '/html/head/title'), 300),
            'description' => $this->meta($xp, 'description', 1000),
            'language' => $this->clean($this->first($xp, '/html/@lang'), 35),
            'author' => $this->meta($xp, 'author', 300),
            'published' => $this->meta($xp, 'article:published_time', 80),
            'modified' => $this->meta($xp, 'article:modified_time', 80),
        ];
        $schema = $this->schemaMetadata($xp);
        foreach (['author', 'published', 'modified'] as $key) {
            if ($metadata[$key] === '' && isset($schema[$key])) $metadata[$key] = $schema[$key];
        }
        $metadata['schema_types'] = $schema['types'];

        $remove = $xp->query('//script|//style|//noscript|//template|//iframe|//object|//embed|//svg|//canvas|//nav|//footer|//aside|//form|//input|//button|//textarea|//select|//dialog');
        // Query uses explicit elements only; hidden descendants handled below.
        if ($remove === false) throw new \RuntimeException('HTML filtering failed');
        $nodes = [];
        foreach ($remove as $node) $nodes[] = $node;
        $hidden = $xp->query('//*[@hidden or @inert or @data-webmcp-exclude or translate(normalize-space(@aria-hidden),"TRUE","true")="true" or @style or @role]');
        foreach ($hidden as $node) {
            $style = $node->getAttribute('style');
            $role = strtolower(trim($node->getAttribute('role')));
            if ($node->hasAttribute('hidden') || $node->hasAttribute('inert') || $node->hasAttribute('data-webmcp-exclude')
                || strtolower(trim($node->getAttribute('aria-hidden'))) === 'true'
                || preg_match('/(?:^|;)\s*(?:display\s*:\s*none|visibility\s*:\s*(?:hidden|collapse))\s*(?:!important\s*)?(?:;|$)/i', $style)
                || in_array($role, ['navigation','complementary','contentinfo','banner','dialog','search'], true)) {
                $nodes[] = $node;
            }
        }
        foreach ($nodes as $node) if ($node->parentNode) $node->parentNode->removeChild($node);

        $root = $xp->query('//main | //*[@role="main"]')->item(0);
        if (!$root) $root = $xp->query('//article')->item(0);
        if (!$root) {
            $root = $xp->query('/html/body')->item(0);
            // Remove page headers from fallback; article headers are retained
            // when a semantic main or article is present.
            $headers = [];
            foreach ($xp->query('/html/body//header[not(ancestor::article)]') as $node) $headers[] = $node;
            foreach ($headers as $node) if ($node->parentNode) $node->parentNode->removeChild($node);
        }
        $parts = [];
        if ($root) $this->walk($root, $parts, 0);
        $text = $this->clean(implode('', $parts), self::MAX_TEXT_CHARS);
        return ['text' => $text, 'metadata' => $metadata, 'untrusted' => true];
    }

    private function walk(\DOMNode $node, array &$parts, int $depth): void
    {
        if ($depth > 256) throw new \RuntimeException('HTML nesting exceeds limit');
        if ($node->nodeType === XML_TEXT_NODE || $node->nodeType === XML_CDATA_SECTION_NODE) {
            $parts[] = $node->nodeValue;
            return;
        }
        $block = in_array(strtolower($node->nodeName), ['address','article','blockquote','br','dd','div','dl','dt','h1','h2','h3','h4','h5','h6','hr','li','main','p','pre','section','table','td','th','tr'], true);
        if ($block) $parts[] = "\n";
        foreach ($node->childNodes as $child) $this->walk($child, $parts, $depth + 1);
        if ($block) $parts[] = "\n";
    }

    private function first(\DOMXPath $xp, string $query): string
    {
        $node = $xp->query($query)->item(0);
        return $node ? (string)$node->nodeValue : '';
    }

    private function meta(\DOMXPath $xp, string $key, int $limit): string
    {
        // Keys come only from the fixed internal list above.
        return $this->clean($this->first($xp, '/html/head/meta[@name="' . $key . '" or @property="' . $key . '"]/@content'), $limit);
    }

    private function clean(string $value, int $limit): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        $value = preg_replace('/[^\S\n]+/u', ' ', $value);
        $value = preg_replace('/ *\n */u', "\n", $value);
        $value = preg_replace('/\n{3,}/u', "\n\n", $value);
        return mb_substr(trim($value), 0, $limit, 'UTF-8');
    }

    private function schemaMetadata(\DOMXPath $xp): array
    {
        $result = ['types' => []];
        $budget = 200;
        foreach ($xp->query('//script[@type="application/ld+json"]') as $node) {
            if ($budget <= 0) break;
            $json = $node->textContent;
            if (strlen($json) > 65536) continue;
            $value = json_decode($json, true, 32);
            if (!is_array($value)) continue;
            $queue = [$value];
            while ($queue && $budget-- > 0) {
                $item = array_pop($queue);
                if (!is_array($item)) continue;
                $types = $item['@type'] ?? [];
                $types = is_string($types) ? [$types] : $types;
                if (is_array($types)) foreach ($types as $type) {
                    if (is_string($type) && preg_match('~^(?:https?://schema\.org/)?[A-Za-z][A-Za-z0-9]{0,60}$~D', $type)) {
                        $result['types'][] = preg_replace('~^https?://schema\.org/~', '', $type);
                    }
                }
                // Only article-like top-level/graph entities; no raw JSON,
                // @id resolution, contact details, arbitrary properties or URLs.
                if (is_array($types) && array_intersect(['Article','BlogPosting','NewsArticle','TechArticle','WebPage'], $types)) {
                    foreach (['datePublished'=>'published','dateModified'=>'modified'] as $field=>$out) {
                        if (!isset($result[$out]) && is_string($item[$field] ?? null)) {
                            $result[$out] = $this->clean($item[$field], 80);
                        }
                    }
                    $author = $item['author'] ?? null;
                    if (is_array($author) && is_string($author['name'] ?? null)) $author = $author['name'];
                    if (!isset($result['author']) && is_string($author)) $result['author'] = $this->clean($author, 300);
                }
                if (isset($item['@graph']) && is_array($item['@graph'])) $queue[] = $item['@graph'];
                foreach ($item as $key=>$child) if (is_int($key) && is_array($child)) $queue[] = $child;
            }
        }
        $result['types'] = array_slice(array_values(array_unique($result['types'])), 0, 30);
        return $result;
    }
}
