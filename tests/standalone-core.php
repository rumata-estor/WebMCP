<?php
/** Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
require __DIR__.'/../packages/core/bootstrap.php';
use WebMCP\ContentCatalog;
use WebMCP\PublicContentSource;
use WebMCP\ContentTools;
use WebMCP\ContentExtractor;

function verify($ok,$label) {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS $label\n";
}
verify(!class_exists('modX',false) && !class_exists('MODX\\Revolution\\modX',false),'no CMS bootstrap');
$catalog = new class implements ContentCatalog {
    public $revoked=false;
    public function inspect(int $id,string $context): ?array {
        if ($this->revoked || $context!=='public' || !in_array($id,[1,2],true)) return null;
        return ['id'=>$id,'parent_id'=>$id===1?0:1,'template_id'=>0,'hidden_from_menu'=>false,'searchable'=>true];
    }
    public function window(string $context,int $offset,int $limit,?int $parent=null): array {
        $items=[];
        foreach ([1,2] as $id) {
            $entry=$this->inspect($id,$context);
            if ($entry && ($parent===null || $parent===$entry['parent_id'])) $items[]=$entry;
        }
        return ['items'=>array_slice($items,$offset,$limit),'next_offset'=>null];
    }
};
$source = new class implements PublicContentSource {
    public $calls=0;
    public function homeId(string $context): ?int {return $context==='public'?1:null;}
    public function verifiedHtml(int $id,string $context): ?string {
        $this->calls++;
        if ($context!=='public'||!in_array($id,[1,2],true)) return null;
        return '<html><head><title>Standalone</title></head><body><main>Public example</main></body></html>';
    }
};
$tools=['get_site_info','get_navigation','search_content','get_page','get_section','get_page_metadata'];
$dispatcher=new ContentTools($catalog,$source,new ContentExtractor(),true,['public'],$tools);
verify($dispatcher->execute('public','get_site_info',[])['id']===1,'site information');
verify($dispatcher->execute('public','get_page',['id'=>1])['text']==='Public example','page content');
verify(!isset($dispatcher->execute('public','get_page_metadata',['id'=>1])['text']),'metadata only');
verify(count($dispatcher->execute('public','get_navigation',[])['items'])===1,'navigation');
verify(count($dispatcher->execute('public','get_section',['id'=>1])['items'])===1,'section');
verify(count($dispatcher->execute('public','search_content',['query'=>'example'])['items'])===2,'search');
foreach ([['private','get_page',['id'=>1]],['public','get_page',['id'=>9]],['public','delete_page',['id'=>1]]] as $call) {
    $before=$source->calls;
    $denied=false;
    try {$dispatcher->execute(...$call);} catch (RuntimeException $e) {$denied=true;}
    verify($denied && $source->calls===$before,'denied before content retrieval');
}
$catalog->revoked=true;
$denied=false;
try {$dispatcher->execute('public','get_page',['id'=>1]);} catch (RuntimeException $e) {$denied=true;}
verify($denied,'revoked access denied');
