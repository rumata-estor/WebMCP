<?php
/** WebMCP — originally developed by Alexander Palochkin.
 * Copyright (c) 2026 Alexander Palochkin.
 * https://alex-palochkin.com/
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
namespace WebMCP;

/** Exact, bounded, UTF-8 response contract, independent of browser validation. */
final class OutputPolicy
{
    private static function requireKeys(array $value, array $keys): void
    {
        if (count($value)!==count($keys) || array_diff($keys,array_keys($value))) self::reject();
    }
    private static function reject(): void { throw new \RuntimeException('Invalid WebMCP response'); }
    private static function integer($v,int $min,int $max): void {
        if (!is_int($v)||$v<$min||$v>$max) self::reject();
    }
    private static function text($v,int $max): void {
        if (!is_string($v)||strlen($v)>4*$max||!mb_check_encoding($v,'UTF-8')||mb_strlen($v,'UTF-8')>$max) self::reject();
    }
    private static function page(array $v,bool $full): void {
        $keys=['id','metadata','untrusted'];
        if ($full) $keys[]='text';
        self::requireKeys($v,$keys);
        self::integer($v['id'],1,2147483647);
        if ($v['untrusted']!==true||!is_array($v['metadata'])) self::reject();
        $m=$v['metadata'];
        $fields=['title'=>300,'description'=>1000,'language'=>35,'author'=>300,'published'=>80,'modified'=>80];
        self::requireKeys($m,array_merge(array_keys($fields),['schema_types']));
        foreach ($fields as $key=>$max) self::text($m[$key],$max);
        if (!is_array($m['schema_types'])||array_values($m['schema_types'])!==$m['schema_types']||count($m['schema_types'])>30) self::reject();
        foreach ($m['schema_types'] as $type) self::text($type,61);
        if ($full) self::text($v['text'],24000);
    }
    public static function validate(string $tool,array $value): array {
        if (in_array($tool,['get_site_info','get_page','get_page_metadata'],true)) {
            self::page($value,$tool==='get_page');
            return $value;
        }
        if (!in_array($tool,['get_navigation','search_content','get_section'],true)) self::reject();
        $keys=['items','next_offset','untrusted'];
        if ($tool==='get_section') $keys[]='section';
        self::requireKeys($value,$keys);
        if ($value['untrusted']!==true||!is_array($value['items'])
            ||array_values($value['items'])!==$value['items']||count($value['items'])>20) self::reject();
        if ($value['next_offset']!==null) self::integer($value['next_offset'],0,10000);
        foreach ($value['items'] as $item) {
            if (!is_array($item)) self::reject();
            self::requireKeys($item,$tool==='search_content'?['id','title','description','excerpt']:['id','title','description']);
            self::integer($item['id'],1,2147483647);
            self::text($item['title'],300); self::text($item['description'],1000);
            if ($tool==='search_content') self::text($item['excerpt'],500);
        }
        if ($tool==='get_section') {
            if (!is_array($value['section'])) self::reject();
            self::page($value['section'],true);
        }
        return $value;
    }
}
