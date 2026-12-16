<?php
/** Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
use MODX\Revolution\modExtraManagerController;
class WebmcpIndexManagerController extends modExtraManagerController {
    public function checkPermissions() {return $this->modx->hasPermission('settings');}
    public function getPageTitle() {return 'WebMCP';}
    public function getLanguageTopics() {return ['webmcp:default'];}
    public function loadCustomCssJs() {
        $this->addCss($this->modx->getOption('assets_url').'components/webmcp/css/manager.css');
    }
    public function process(array $scriptProperties = []) {
        $this->modx->lexicon->load('webmcp:default');
        require_once dirname(__DIR__).'/manager/dashboard.php';
        return \WebMCP\ManagerDashboard::render($this->modx);
    }
}
