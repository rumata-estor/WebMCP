<?php
/** Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
function loadLexicon($lang) {
    $_lang=[];
    require __DIR__.'/../core/components/webmcp/lexicon/'.$lang.'/default.inc.php';
    return $_lang;
}
$en=loadLexicon('en'); $ru=loadLexicon('ru');
if (array_keys($en)!==array_keys($ru)) throw new RuntimeException('Lexicon mismatch');
foreach ([$en,$ru] as $lexicon) foreach($lexicon as $key=>$text) if (!is_string($text)||trim($text)==='') throw new RuntimeException('Missing text: '.$key);
foreach(require __DIR__.'/../_build/data/settings.php' as $key=>$definition) {
    foreach(['setting_webmcp.'.$key,'setting_webmcp.'.$key.'_desc'] as $name) {
        if (!isset($en[$name],$ru[$name])) throw new RuntimeException('Missing setting lexicon: '.$name);
    }
}
echo count($en)." matching bilingual lexicon keys\n";
