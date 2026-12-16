<?php
/** WebMCP — originally developed by Alexander Palochkin.
 * Copyright (c) 2026 Alexander Palochkin.
 * https://alex-palochkin.com/
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
namespace WebMCP;

/** Trusted administrator settings. Never construct from a tool payload. */
final class Configuration
{
    private const KEYS = ['enabled','contexts','excluded_resources','excluded_templates','include_hidden','enabled_tools'];

    public static function validateScope($enabled, array $contexts, array $tools, $includeHidden): void
    {
        if (!is_bool($enabled) || !is_bool($includeHidden)
            || array_values($contexts) !== $contexts || count($contexts) > 100
            || array_values($tools) !== $tools || count($tools) > 6) {
            throw new \InvalidArgumentException('Invalid WebMCP configuration');
        }
        foreach ($contexts as $context) {
            if (!is_string($context) || !preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,99}$/D', $context)
                || in_array(strtolower($context), ['mgr','root'], true)) {
                throw new \InvalidArgumentException('Invalid context configuration');
            }
        }
        foreach ($tools as $tool) {
            if (!is_string($tool) || !in_array($tool, RequestPolicy::toolNames(), true)) {
                throw new \InvalidArgumentException('Invalid tool configuration');
            }
        }
        if (count(array_unique($contexts)) !== count($contexts) || count(array_unique($tools)) !== count($tools)) {
            throw new \InvalidArgumentException('Duplicate configuration entry');
        }
    }

    private static function csv(string $value): array
    {
        if (strlen($value) > 16384) throw new \InvalidArgumentException('Configuration too large');
        if (trim($value) === '') return [];
        $items = array_map('trim', explode(',', $value));
        if (in_array('', $items, true) || count(array_unique($items)) !== count($items)) {
            throw new \InvalidArgumentException('Invalid configuration list');
        }
        return $items;
    }

    private static function ids(string $value, int $min): array
    {
        $items = self::csv($value);
        if (count($items) > 1000) throw new \InvalidArgumentException('Too many exclusions');
        $ids = [];
        foreach ($items as $item) {
            if (!preg_match('/^(?:0|[1-9][0-9]{0,9})$/D', $item)
                || (float)$item > 2147483647 || (int)$item < $min) {
                throw new \InvalidArgumentException('Invalid exclusion ID');
            }
            $ids[] = (int)$item;
        }
        return $ids;
    }

    /** Parse native string settings, rejecting the entire configuration on error. */
    public static function parse(array $raw): array
    {
        if (count($raw) !== count(self::KEYS)) throw new \InvalidArgumentException('Incomplete configuration');
        foreach (self::KEYS as $key) {
            if (!array_key_exists($key, $raw) || !is_string($raw[$key])) {
                throw new \InvalidArgumentException('Invalid setting type');
            }
        }
        if (!in_array($raw['enabled'], ['0','1'], true)
            || !in_array($raw['include_hidden'], ['0','1'], true)) {
            throw new \InvalidArgumentException('Invalid boolean setting');
        }
        $out = [
            'enabled'=>$raw['enabled']==='1',
            'contexts'=>self::csv($raw['contexts']),
            'excluded_resources'=>self::ids($raw['excluded_resources'],1),
            'excluded_templates'=>self::ids($raw['excluded_templates'],0),
            'include_hidden'=>$raw['include_hidden']==='1',
            'enabled_tools'=>self::csv($raw['enabled_tools']),
        ];
        self::validateScope($out['enabled'],$out['contexts'],$out['enabled_tools'],$out['include_hidden']);
        return $out;
    }
}
