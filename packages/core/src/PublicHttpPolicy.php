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

/** Fixed-origin policy for anonymous probes. No request-derived origin or URL. */
final class PublicHttpPolicy
{
    public static function originHost(string $origin): ?string
    {
        if (!preg_match('~^https://([a-z0-9](?:[a-z0-9.-]*[a-z0-9])?)$~D', $origin, $match)) return null;
        $host = $match[1];
        if (strlen($host) > 253 || strpos($host, '.') === false || filter_var($host, FILTER_VALIDATE_IP)
            || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || preg_match('/\.(?:localhost|local|internal|test|invalid|example|onion)$/D', $host)
            || !preg_match('/\.[a-z][a-z0-9-]*$/D', $host)) return null;
        return $host;
    }

    public static function allowsUrl(string $origin, string $url, int $id): bool
    {
        if (!self::originHost($origin) || $id < 1 || strlen($url) > 2048
            || preg_match('/[\x00-\x20\x7f-\xff\\\\]/', $url) || preg_match('/%(?:00|0a|0d|5c)/i', $url)) return false;
        if (strpos($url, $origin . '/') !== 0) return false;
        $parts = parse_url($url);
        return is_array($parts) && ($parts['scheme'] ?? '') === 'https'
            && ($parts['host'] ?? '') === self::originHost($origin)
            && !isset($parts['user'], $parts['pass']) && !isset($parts['user']) && !isset($parts['pass'])
            && !isset($parts['port']) && !isset($parts['fragment'])
            && (!isset($parts['query']) || $parts['query'] === 'id=' . $id);
    }

    /** IPv4 only in the first version; reject special-use and non-global ranges. */
    public static function publicIpv4(string $ip): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return false;
        $octets = array_map('intval', explode('.', $ip));
        [$a,$b,$c] = $octets;
        if ($a === 0 || $a >= 224 || $a === 10 || $a === 127
            || ($a === 100 && $b >= 64 && $b <= 127)
            || ($a === 169 && $b === 254)
            || ($a === 172 && $b >= 16 && $b <= 31)
            || ($a === 192 && ($b === 168 || ($b === 0 && in_array($c,[0,2],true)) || ($b === 88 && $c === 99)))
            || ($a === 198 && (in_array($b,[18,19],true) || ($b === 51 && $c === 100)))
            || ($a === 203 && $b === 0 && $c === 113)) return false;
        return true;
    }

    /**
     * The site's future trusted MODX response plugin must emit these markers
     * only after routing/authorization for a fresh anonymous public response.
     * The unpredictable probe token prevents acceptance of a stale response.
     */
    public static function acceptsResponse(int $status, array $headers, string $body, int $id, string $context, string $probe): bool
    {
        if ($status !== 200 || $body === '' || strlen($body) > 2097152
            || !mb_check_encoding($body, 'UTF-8') || !preg_match('/^[a-f0-9]{32}$/D', $probe)) return false;
        $expected = [
            'x-webmcp-resource'=>(string)$id,
            'x-webmcp-context'=>$context,
            'x-webmcp-probe'=>$probe,
            'x-webmcp-anonymous'=>'1',
        ];
        foreach ($expected as $name=>$value) if (($headers[$name] ?? null) !== [$value]) return false;
        // Fresh probe identity is necessary, not sufficient for public
        // provenance. Refuse ambiguous cache/session/authentication signals.
        foreach (['set-cookie','set-cookie2','www-authenticate','proxy-authenticate','location','content-range'] as $name) {
            if (isset($headers[$name])) return false;
        }
        if (isset($headers['age']) && $headers['age'] !== ['0']) return false;
        if (isset($headers['content-encoding']) && $headers['content-encoding'] !== ['identity']) return false;
        $cache = $headers['cache-control'] ?? [];
        if (count($cache) !== 1) return false;
        $directives = array_map('trim', explode(',', strtolower($cache[0])));
        if (!in_array('no-store', $directives, true)) return false;
        foreach ($directives as $directive) {
            if (preg_match('/^(?:private|public|s-maxage|max-age)(?:\s*=|$)/', $directive)) return false;
        }
        foreach ($headers['vary'] ?? [] as $vary) {
            foreach (explode(',', strtolower($vary)) as $field) {
                if (in_array(trim($field), ['*','cookie','authorization','proxy-authorization'], true)) return false;
            }
        }
        $type = $headers['content-type'] ?? [];
        return count($type) === 1 && preg_match('~^text/html(?:\s*;\s*charset\s*=\s*"?utf-8"?)?\s*$~iD', $type[0])
            && !isset($headers['location']) && !isset($headers['www-authenticate']);
    }
}
