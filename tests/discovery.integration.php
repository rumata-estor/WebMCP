<?php
/** Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
require __DIR__ . '/../_build/bootstrap.php';
require __DIR__ . '/../core/components/webmcp/src/Platform/ModxRepository.php';
require __DIR__ . '/../packages/core/bootstrap.php';
require __DIR__ . '/../core/components/webmcp/src/ContentDiscovery.php';
use WebMCP\Platform\ModxRepository;
use WebMCP\ContentDiscovery;
if (getenv('WEBMCP_DISPOSABLE_CI') !== '1') throw new RuntimeException('Disposable CI only');
$prefix = getenv('WEBMCP_PLATFORM') === 'modx3' ? 'MODX\\Revolution\\' : '';
function verify($ok, $label) {
    if (!$ok) throw new RuntimeException('Discovery check failed: ' . $label);
    echo "PASS $label\n";
}
function fixture($class, $fields) {
    global $modx, $prefix;
    $object = $modx->newObject($prefix . $class);
    foreach ($fields as $key => $value) $object->set($key, $value);
    if (!$object->save()) {
        // Only disposable fixture values are logged.
        throw new RuntimeException('Cannot save fixture ' . $class . ': ' . json_encode($object->toArray()));
    }
    return $object;
}
function page(array $overrides = []): int {
    global $prefix;
    $fields = array_merge([
        'pagetitle'=>'WebMCP fixture', 'alias'=>'webmcp-' . bin2hex(random_bytes(5)),
        'context_key'=>'web', 'parent'=>0, 'published'=>1, 'deleted'=>0,
        'class_key'=>$prefix . 'modDocument', 'content_type'=>1, 'content_dispo'=>0,
        'template'=>0, 'hidemenu'=>0, 'searchable'=>1
    ], $overrides);
    return (int)fixture('modResource', $fields)->get('id');
}
$repo = new ModxRepository($modx);
verify($repo->contextIsUnrestricted('web'), 'installed web context allows anonymous load');
$discovery = new ContentDiscovery($repo, ['web']);
verify(in_array('web', $repo->contextKeys(), true), 'context detection');
// Verify the untouched stock installation before creating any fixtures.
$homeId = (int)$modx->getOption('site_start', null, 1);
verify($homeId > 0, 'standard site start ID');
$home = $repo->resource($homeId);
verify($home && $home['context_key'] === 'web', 'standard web homepage exists');
echo 'Stock homepage: ' . json_encode($home) . PHP_EOL;
verify($discovery->inspect($homeId,'web') !== null, 'standard homepage discovered');

$public = page();
$unpublished = page(['published'=>0]);
$deleted = page(['deleted'=>1]);
$future = page(['pub_date'=>time()+86400]);
$expired = page(['unpub_date'=>time()-86400]);
$child = page(['parent'=>$unpublished]);
$hidden = page(['hidemenu'=>1,'searchable'=>0]);
$grouped = page();
$group = fixture('modResourceGroup', ['name'=>'WebMCP private test','description'=>'Disposable group']);
fixture('modResourceGroupResource', ['document_group'=>(int)$group->get('id'),'document'=>$grouped]);
$groupChild = page(['parent'=>$grouped]);
echo 'Public fixture structural facts: ' . json_encode($repo->resource($public)) . PHP_EOL;
echo 'Public fixture unrestricted: ' . json_encode($repo->resourceIsUnrestricted($public)) . PHP_EOL;
echo 'Public fixture HTML: ' . json_encode($repo->isHtml(1)) . PHP_EOL;
verify($discovery->inspect($public,'web') !== null, 'public document');
foreach ([$unpublished,$deleted,$future,$expired,$child,$grouped,$groupChild] as $id) {
    verify($discovery->inspect($id,'web') === null, 'excluded fixture ' . $id);
}
verify($discovery->inspect($hidden,'web')['hidden_from_menu'] === true, 'hidden menu flag');
verify($discovery->inspect($hidden,'web')['searchable'] === false, 'searchable flag');
verify($discovery->inspect($public,'mgr') === null, 'manager context refused');
verify($discovery->inspect($public,'en') === null, 'other context refused');
verify((new ContentDiscovery($repo,['web'],[$public]))->inspect($public,'web') === null, 'explicit exclusion');
verify((new ContentDiscovery($repo,['web'],[],[0]))->inspect($public,'web') === null, 'template exclusion');
$ids = array_column($discovery->scan('web'), 'id');
verify(in_array($public,$ids,true) && !in_array($grouped,$ids,true), 'scan filtered');


$publicChild = page(['parent'=>$public]);
$source = new class($public, $publicChild) implements \WebMCP\PublicContentSource {
    public $calls = [];
    private $home;
    private $child;
    public function __construct($home, $child) {$this->home=$home; $this->child=$child;}
    public function homeId(string $context): ?int {return $this->home;}
    public function verifiedHtml(int $id, string $context): ?string {
        $this->calls[]=$id;
        if (!in_array($id, [$this->home,$this->child], true)) return null;
        return '<html><head><title>MODX public</title></head><body><main>Public MODX text</main></body></html>';
    }
};
$tools = ['get_site_info','get_navigation','search_content','get_page','get_section','get_page_metadata'];
$dispatcher = new \WebMCP\ContentTools($discovery,$source,new \WebMCP\ContentExtractor(),true,['web'],$tools);
verify($dispatcher->execute('web','get_page',['id'=>$public])['text'] === 'Public MODX text', 'get_page');
verify(!isset($dispatcher->execute('web','get_page_metadata',['id'=>$public])['text']), 'metadata only');
verify($dispatcher->execute('web','get_site_info',[])['id'] === $public, 'get_site_info');
verify(in_array($public,array_column($dispatcher->execute('web','get_navigation',['limit'=>20])['items'],'id'),true), 'get_navigation');
verify(in_array($publicChild,array_column($dispatcher->execute('web','get_section',['id'=>$public])['items'],'id'),true), 'get_section');
verify(in_array($public,array_column($dispatcher->execute('web','search_content',['query'=>'modx','limit'=>20])['items'],'id'),true), 'search_content');
$before = count($source->calls);
foreach ([$unpublished,$deleted,$grouped,$groupChild,$hidden] as $privateId) {
    $denied=false;
    try {$dispatcher->execute('web','get_page',['id'=>$privateId]);} catch (RuntimeException $e) {$denied=true;}
    verify($denied,'dispatcher denied ' . $privateId);
}
verify(count($source->calls)===$before,'denied resources never reach provider');
$unknown = page();
$denied=false;
try {$dispatcher->execute('web','get_page',['id'=>$unknown]);} catch (RuntimeException $e) {$denied=true;}
verify($denied,'missing public provenance denied');
