<?php
/** Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
require __DIR__ . '/../packages/core/src/RequestPolicy.php';
use WebMCP\RequestPolicy;
function check($condition) {
    if (!$condition) throw new RuntimeException('Assertion failed');
}
function denied($callback) {
    try { $callback(); } catch (RuntimeException | InvalidArgumentException $e) { return; }
    throw new RuntimeException('Expected denial');
}
$tools = ['get_page','search_content','get_navigation'];
$call = function ($tool, $args, $enabled = true, $context = 'web') use ($tools) {
    return RequestPolicy::authorize($enabled, ['web','mgr'], $tools, $context, $tool, $args);
};
check($call('get_page',['id'=>1]) === ['id'=>1]);
check($call('search_content',['query'=>' MODX ']) === ['query'=>'MODX','offset'=>0,'limit'=>10]);
foreach ([0,-1,'1',null,1.2,2147483648] as $id) denied(function () use ($call,$id) {$call('get_page',['id'=>$id]);});
denied(function () use ($call) {$call('get_page',['id'=>1,'context'=>'mgr']);});
denied(function () use ($call) {$call('get_page',['id'=>1],false);});
denied(function () use ($call) {$call('get_page',['id'=>1],true,'mgr');});
denied(function () use ($call) {$call('get_page',['id'=>1],true,'en');});
denied(function () use ($call) {$call('delete_page',[]);});
denied(function () use ($call) {$call('get_site_info',[]);});
denied(function () use ($call) {$call('search_content',['query'=>' ']);});
denied(function () use ($call) {$call('search_content',['query'=>str_repeat('я',201)]);});
denied(function () use ($call) {$call('search_content',['query'=>'test','limit'=>21]);});
$facts=['context'=>'web','published'=>true,'deleted'=>false,'anonymousAccess'=>true,'ancestorsPublic'=>true,'excluded'=>false];
check(RequestPolicy::permitsResource($facts,'web'));
foreach ($facts as $key=>$value) {
    $missing=$facts; unset($missing[$key]);
    check(!RequestPolicy::permitsResource($missing,'web'));
    $wrong=$facts; $wrong[$key]=is_bool($value)?!$value:'en';
    check(!RequestPolicy::permitsResource($wrong,'web'));
}
check(!RequestPolicy::permitsResource($facts,'en'));
echo "Request policy tests passed\n";
