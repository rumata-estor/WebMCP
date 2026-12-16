<?php
/** WebMCP — originally developed by Alexander Palochkin.
 * Copyright (c) 2026 Alexander Palochkin.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
require __DIR__.'/../packages/core/bootstrap.php';
use WebMCP\{Configuration,OutputPolicy,WorkBudget,ContentCatalog,PublicContentSource,ContentExtractor,ContentTools};
function check($ok,$label) {if (!$ok) throw new RuntimeException($label);echo "PASS $label\n";}
function reject($fn,$label) {
    $denied=false;
    try {$fn();} catch (RuntimeException | InvalidArgumentException $e) {$denied=true;}
    check($denied,$label);
}
$raw=['enabled'=>'1','contexts'=>'web,en','excluded_resources'=>'12, 34','excluded_templates'=>'0,2','include_hidden'=>'0','enabled_tools'=>'get_page,get_navigation'];
$parsed=Configuration::parse($raw);
check($parsed['enabled']===true&&$parsed['excluded_resources']===[12,34]&&$parsed['excluded_templates']===[0,2]&&$parsed['include_hidden']===false,'strict config parsing');
foreach ([
    ['enabled'=>'false'],['enabled'=>true],['include_hidden'=>'2'],['contexts'=>'web,mgr'],
    ['contexts'=>'ROOT'],['contexts'=>'web,,en'],['contexts'=>'web,web'],['contexts'=>'web/other'],
    ['excluded_resources'=>'0'],['excluded_resources'=>'1e2'],['excluded_resources'=>'2147483648'],
    ['excluded_templates'=>'-1'],['excluded_templates'=>'01'],['enabled_tools'=>'delete_page'],
    ['enabled_tools'=>'get_page,get_page'],['enabled_tools'=>'get_page,']
] as $change) reject(function()use($raw,$change){Configuration::parse(array_replace($raw,$change));},'reject invalid setting '.array_key_first($change));
$missing=$raw;unset($missing['contexts']);
reject(function()use($missing){Configuration::parse($missing);},'reject missing configuration');
reject(function()use($raw){Configuration::parse($raw+['unknown'=>'1']);},'reject unknown configuration');
$meta=['title'=>'Title','description'=>'','language'=>'en','author'=>'','published'=>'','modified'=>'','schema_types'=>[]];
$page=['id'=>1,'metadata'=>$meta,'untrusted'=>true,'text'=>'Example'];
check(OutputPolicy::validate('get_page',$page)===$page,'server response contract');
foreach ([
    ['secret'=>'fixture'],['id'=>'1'],['untrusted'=>false],['text'=>str_repeat('x',24001)],['text'=>"\xFF"],
    ['metadata'=>$meta+['private'=>'fixture']],['metadata'=>array_replace($meta,['schema_types'=>['bad'=>1]])],
] as $change) reject(function()use($page,$change){OutputPolicy::validate('get_page',array_replace($page,$change));},'reject output '.array_key_first($change));
reject(function()use($page){OutputPolicy::validate('get_page_metadata',$page);},'metadata must not include text');
reject(function(){OutputPolicy::validate('search_content',['items'=>[],'next_offset'=>10001,'untrusted'=>true]);},'reject invalid output cursor');
$budget=new WorkBudget();
for($i=0;$i<64;$i++) $budget->call();
reject(function()use($budget){$budget->call();},'adapter call budget');
$budget=new WorkBudget();
$chunk=str_repeat('x',2097152);
for($i=0;$i<4;$i++) $budget->html($chunk);
reject(function()use($budget){$budget->html('x');},'aggregate HTML budget');
$catalog=new class implements ContentCatalog {
    public $entry=['id'=>1,'parent_id'=>0,'template_id'=>0,'hidden_from_menu'=>false,'searchable'=>true];
    public $customWindow=null;
    public function inspect(int $id,string $context): ?array {return $this->entry;}
    public function window(string $context,int $offset,int $limit,?int $parent=null): array {
        return $this->customWindow??['items'=>[$this->entry],'next_offset'=>null];
    }
};
$source=new class implements PublicContentSource {
    public $calls=0;
    public $afterRead=null;
    public function homeId(string $context): ?int {return 1;}
    public function verifiedHtml(int $id,string $context): ?string {
        $this->calls++;
        if ($this->afterRead!==null) ($this->afterRead)();
        return '<main>Example</main>';
    }
};
$dispatcher=new ContentTools($catalog,$source,new ContentExtractor(),true,['web'],['get_page','get_navigation']);
$original=$catalog->entry;
foreach ([['id'=>2],['hidden_from_menu'=>0],['searchable'=>'false'],['secret'=>'fixture'],['parent_id'=>1]] as $change) {
    $catalog->entry=array_replace($original,$change);
    reject(function()use($dispatcher){$dispatcher->execute('web','get_page',['id'=>1]);},'reject malformed adapter record');
}
check($source->calls===0,'no retrieval for malformed records');
$catalog->entry=$original;
foreach ([
    ['items'=>[$original,$original],'next_offset'=>null],
    ['items'=>[array_replace($original,['parent_id'=>2])],'next_offset'=>null],
    ['items'=>[$original],'next_offset'=>0],
    ['items'=>[$original],'next_offset'=>11],
    ['items'=>array_fill(0,21,$original),'next_offset'=>null],
] as $window) {
    $catalog->customWindow=$window;
    reject(function()use($dispatcher){$dispatcher->execute('web','get_navigation',[]);},'reject malformed adapter window');
}
check($source->calls===0,'no retrieval for malformed windows');
$catalog->customWindow=null;
$source->afterRead=function()use($catalog){$catalog->entry=null;};
reject(function()use($dispatcher){$dispatcher->execute('web','get_page',['id'=>1]);},'deny access revoked during retrieval');
reject(function()use($catalog,$source){new ContentTools($catalog,$source,new ContentExtractor(),'false',['web'],['get_page']);},'reject coerced enable flag');
