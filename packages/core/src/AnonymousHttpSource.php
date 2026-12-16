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
 * Unwired anonymous public HTML transport. Trusted configuration provides
 * approved HTTPS origins, home IDs and a CMS URL resolver. Never pass tool
 * input, HTTP Host or arbitrary external URLs as configuration.
 */
final class AnonymousHttpSource implements PublicContentSource
{
    private $origins;
    private $homeIds;
    private $urlForId;
    private $deadline;
    private $resolved = [];

    public function __construct(array $origins, array $homeIds, callable $urlForId)
    {
        $this->origins = $origins;
        $this->homeIds = $homeIds;
        $this->urlForId = $urlForId;
        $this->deadline = microtime(true) + 12.0;
    }

    public function homeId(string $context): ?int
    {
        $id = $this->homeIds[$context] ?? null;
        return isset($this->origins[$context]) && is_int($id) && $id > 0 ? $id : null;
    }

    public function verifiedHtml(int $id, string $context): ?string
    {
        $origin = $this->origins[$context] ?? null;
        if (!is_string($origin) || !extension_loaded('curl') || microtime(true) >= $this->deadline) return null;
        $host = PublicHttpPolicy::originHost($origin);
        if ($host === null || in_array($context, ['mgr','root'], true)) return null;
        $url = ($this->urlForId)($id, $context);
        if (!is_string($url) || !PublicHttpPolicy::allowsUrl($origin, $url, $id)) return null;

        // Pin a validated IPv4 address to the TLS hostname. Reject a mixed
        // public/private DNS answer instead of choosing the public member.
        if (!isset($this->resolved[$host])) {
            $addresses = gethostbynamel($host);
            if (!$addresses) return null;
            foreach ($addresses as $address) if (!PublicHttpPolicy::publicIpv4($address)) return null;
            $this->resolved[$host] = $addresses[0];
        }
        $ip = $this->resolved[$host];
        $remaining = (int)(($this->deadline - microtime(true)) * 1000);
        if ($remaining < 100) return null;
        $probe = bin2hex(random_bytes(16));
        $headers = [];
        $headerBytes = 0;
        $body = '';
        $ch = curl_init($url);
        if ($ch === false) return null;
        try {
            $configured = curl_setopt_array($ch, [
                CURLOPT_HTTPGET=>true,
                CURLOPT_FOLLOWLOCATION=>false,
                CURLOPT_MAXREDIRS=>0,
                CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
                CURLOPT_SSL_VERIFYPEER=>true,
                CURLOPT_SSL_VERIFYHOST=>2,
                CURLOPT_PROXY=>'',
                CURLOPT_NOPROXY=>'*',
                CURLOPT_NETRC=>CURL_NETRC_IGNORED,
                CURLOPT_RESOLVE=>[$host . ':443:' . $ip],
                CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,
                CURLOPT_CONNECTTIMEOUT_MS=>min(2000,$remaining),
                CURLOPT_TIMEOUT_MS=>min(4000,$remaining),
                CURLOPT_NOSIGNAL=>true,
                CURLOPT_HTTPHEADER=>[
                    'Accept: text/html', 'Accept-Encoding: identity', 'Cache-Control: no-cache, no-store',
                    'Pragma: no-cache', 'X-WebMCP-Probe: ' . $probe,
                ],
                CURLOPT_HEADERFUNCTION=>function ($ch, $line) use (&$headers,&$headerBytes) {
                    $length = strlen($line);
                    $headerBytes += $length;
                    if ($headerBytes > 32768) return 0;
                    if (preg_match('~^HTTP/\S+\s+\d{3}~', $line)) $headers = [];
                    elseif (strpos($line, ':') !== false) {
                        [$name,$value] = explode(':',$line,2);
                        $headers[strtolower(trim($name))][] = trim($value);
                    }
                    return $length;
                },
                CURLOPT_WRITEFUNCTION=>function ($ch, $chunk) use (&$body) {
                    if (strlen($body)+strlen($chunk) > 2097152) return 0;
                    $body .= $chunk;
                    return strlen($chunk);
                },
            ]);
            if (!$configured || curl_exec($ch) === false
                || curl_getinfo($ch,CURLINFO_PRIMARY_IP) !== $ip) return null;
            $status = (int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
            return PublicHttpPolicy::acceptsResponse($status,$headers,$body,$id,$context,$probe) ? $body : null;
        } finally {
            curl_close($ch);
        }
    }
}
