<?php
/**
 * WebMCP — CMS-independent core
 * Originally developed by Alexander Palochkin.
 * Copyright (c) 2026 Alexander Palochkin.
 * https://alex-palochkin.com/
 * https://github.com/rumata-estor/WebMCP
 * GNU GPLv3 with Section 7(b) attribution.
 * See LICENSE and ADDITIONAL-TERMS.md.
 */
namespace WebMCP;

/**
 * Independent server request boundary. No CMS queries or public route here.
 * Context must come from trusted CMS routing, never from tool input.
 */
final class RequestPolicy
{
    private const TOOLS = [
        'get_site_info' => [],
        'get_navigation' => ['parent_id', 'offset', 'limit'],
        'search_content' => ['query', 'offset', 'limit'],
        'get_page' => ['id'],
        'get_section' => ['id', 'offset', 'limit'],
        'get_page_metadata' => ['id'],
    ];

    public static function toolNames(): array { return array_keys(self::TOOLS); }

    public static function authorize($enabled, array $contexts, array $tools, string $context, string $tool, array $input): array
    {
        if ($enabled !== true || $context === '' || in_array(strtolower($context), ['mgr', 'root'], true) ||
            !in_array($context, $contexts, true) ||
            !array_key_exists($tool, self::TOOLS) || !in_array($tool, $tools, true)) {
            throw new \RuntimeException('WebMCP request not permitted');
        }
        foreach ($input as $key => $value) {
            if (!in_array($key, self::TOOLS[$tool], true)) {
                throw new \InvalidArgumentException('Unknown argument');
            }
        }
        $out = [];
        foreach (self::TOOLS[$tool] as $key) {
            if ($key === 'query') {
                if (!isset($input[$key]) || !is_string($input[$key]) ||
                    strlen($input[$key]) > 800 || !mb_check_encoding($input[$key], 'UTF-8')) {
                    throw new \InvalidArgumentException('Invalid query');
                }
                $value = trim($input[$key]);
                if (mb_strlen($value, 'UTF-8') < 1 || mb_strlen($value, 'UTF-8') > 200) {
                    throw new \InvalidArgumentException('Invalid query length');
                }
            } else {
                $default = ['parent_id' => 0, 'offset' => 0, 'limit' => 10];
                if (!array_key_exists($key, $input) && !array_key_exists($key, $default)) {
                    throw new \InvalidArgumentException('Missing argument');
                }
                $value = array_key_exists($key, $input) ? $input[$key] : $default[$key];
                $min = in_array($key, ['id', 'limit'], true) ? 1 : 0;
                $max = ['limit' => 20, 'offset' => 10000][$key] ?? 2147483647;
                if (!is_int($value) || $value < $min || $value > $max) {
                    throw new \InvalidArgumentException('Invalid integer');
                }
            }
            $out[$key] = $value;
        }
        return $out;
    }

    /**
     * A deny-by-default gate for trusted, freshly obtained CMS authorization
     * facts. A future adapter must derive these facts from anonymous access
     * checks, including ancestry and policy; never from an HTTP payload.
     */
    public static function permitsResource(array $facts, string $context): bool
    {
        return $context !== '' && !in_array(strtolower($context), ['mgr', 'root'], true) &&
            ($facts['context'] ?? null) === $context &&
            ($facts['published'] ?? null) === true &&
            ($facts['deleted'] ?? null) === false &&
            ($facts['anonymousAccess'] ?? null) === true &&
            ($facts['ancestorsPublic'] ?? null) === true &&
            ($facts['excluded'] ?? null) === false;
    }
}
