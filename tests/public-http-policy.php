<?php
/** Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
require __DIR__ . '/../packages/core/src/PublicHttpPolicy.php';
require __DIR__ . '/../packages/core/src/PublicContentSource.php';
require __DIR__ . '/../packages/core/src/AnonymousHttpSource.php';
use WebMCP\PublicHttpPolicy as Policy;
function verify($ok,$label) {if (!$ok) throw new RuntimeException($label); echo "PASS $label\n";}
$origin='https://www.example.com';
verify(Policy::allowsUrl($origin,$origin.'/article',1),'same HTTPS origin');
verify(Policy::allowsUrl($origin,$origin.'/index.php?id=1',1),'exact resource query');
foreach (['http://www.example.com/a','https://www.example.com.evil.com/a','https://www.example.com@evil.com/a','https://www.example.com:443/a','https://www.example.com/a?id=2','https://www.example.com/a?token=x','https://www.example.com/a#x','https://www.example.com/a%0d%0a','https://www.example.com/a\\b','https://127.0.0.1/a'] as $url) verify(!Policy::allowsUrl($origin,$url,1),'reject unsafe or mismatched URL');
foreach (['http://example.com','https://127.0.0.1','https://localhost','https://abc.local','https://192.168.1.1','https://2130706433','https://example.com/'] as $url) verify(Policy::originHost($url)===null,'reject invalid origin');
foreach (['127.0.0.1','0.0.0.0','10.1.2.3','100.64.1.2','169.254.169.254','172.16.0.1','192.168.1.1','192.0.0.1','192.0.2.1','198.18.1.1','198.51.100.1','203.0.113.1','224.1.1.1','240.0.0.1','::1','::ffff:127.0.0.1'] as $ip) verify(!Policy::publicIpv4($ip),'reject non-public IP');
verify(Policy::publicIpv4('8.8.8.8'),'public IPv4');
$probe=str_repeat('a',32);
$headers=['cache-control'=>['no-store'],'content-type'=>['text/html; charset=UTF-8'],'x-webmcp-resource'=>['1'],'x-webmcp-context'=>['web'],'x-webmcp-probe'=>[$probe],'x-webmcp-anonymous'=>['1']];
verify(Policy::acceptsResponse(200,$headers,'<main>public</main>',1,'web',$probe),'fresh matching anonymous HTML');
foreach (array_keys($headers) as $key) {
    $missing=$headers; unset($missing[$key]);
    verify(!Policy::acceptsResponse(200,$missing,'public',1,'web',$probe),'reject missing '.$key);
    $duplicate=$headers; $duplicate[$key][]=$headers[$key][0];
    verify(!Policy::acceptsResponse(200,$duplicate,'public',1,'web',$probe),'reject duplicate '.$key);
}
foreach ([301,302,401,403,404,500] as $status) verify(!Policy::acceptsResponse($status,$headers,'public',1,'web',$probe),'reject non-200');
verify(!Policy::acceptsResponse(200,$headers,'public',2,'web',$probe),'reject wrong resource');
verify(!Policy::acceptsResponse(200,$headers,'public',1,'en',$probe),'reject wrong context');
verify(!Policy::acceptsResponse(200,$headers,'public',1,'web',str_repeat('b',32)),'reject stale probe');
verify(!Policy::acceptsResponse(200,$headers,str_repeat('x',2097153),1,'web',$probe),'reject oversized response');
$source=new WebMCP\AnonymousHttpSource(['web'=>$origin],['web'=>1],function(){return 'https://127.0.0.1/private';});
verify($source->homeId('web')===1 && $source->homeId('en')===null,'configured home only');
verify($source->verifiedHtml(1,'web')===null,'invalid URL blocked before network');
verify($source->verifiedHtml(1,'en')===null,'unapproved context blocked');

foreach ([
    ['set-cookie'=>['fixture=1']],
    ['cache-control'=>['private, no-store']],
    ['cache-control'=>['public, no-store']],
    ['cache-control'=>['no-store, max-age=60']],
    ['cache-control'=>['no-cache']],
    ['age'=>['1']],
    ['vary'=>['Accept-Encoding, Cookie']],
    ['vary'=>['Authorization']],
    ['vary'=>['*']],
    ['content-encoding'=>['gzip']],
    ['content-range'=>['bytes 0-5/6']],
] as $change) verify(!Policy::acceptsResponse(200,array_replace($headers,$change),'fixture',1,'web',$probe),'reject ambiguous response '.array_key_first($change));
