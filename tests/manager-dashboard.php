<?php
/** Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
require __DIR__.'/../core/components/webmcp/manager/dashboard.php';
class ManagerFixture {
    public $allowed=true;
    public $strings=[];
    public $missing=[];
    public function __construct($language) {
        $_lang=[];
        require __DIR__.'/../core/components/webmcp/lexicon/'.$language.'/default.inc.php';
        $this->strings=$_lang;
    }
    public function hasPermission($permission) { return $permission==='settings' && $this->allowed; }
    public function lexicon($key) {
        if (!isset($this->strings[$key])) {$this->missing[]=$key;return $key;}
        return $this->strings[$key];
    }
    public function getOption($key,$options=null,$default=null) {
        return ['webmcp.contexts'=>'<script>alert(1)</script>', 'webmcp.enabled'=>'1',
            'webmcp.enabled_tools'=>'get_page','manager_url'=>'/manager/'][$key]??$default;
    }
    public function getVersionData() { throw new RuntimeException('fixture has no CMS database'); }
    public function log($level,$message) {}
}
foreach (['en','ru'] as $lang) {
    $fixture=new ManagerFixture($lang);
    $html=\WebMCP\ManagerDashboard::render($fixture);
    if ($fixture->missing || strpos($html,'<script>')!==false
        || strpos($html,'&lt;script&gt;')===false
        || strpos($html,$fixture->strings['webmcp_development_notice'])===false
        || strpos($html,$fixture->strings['webmcp_inactive'])===false
        || strpos($html,'alex-palochkin.com')===false) throw new RuntimeException('Dashboard rendering failed: '.$lang);
    foreach (['overview','content','tools','testing','about'] as $id)
        if (strpos($html,'id="webmcp-'.$id.'"')===false) throw new RuntimeException('Missing section');
    $fixture->allowed=false;
    if (\WebMCP\ManagerDashboard::render($fixture)!=='') throw new RuntimeException('Unauthorized dashboard rendered');
    echo "PASS dashboard $lang; localized, escaped, permission-gated\n";
}
