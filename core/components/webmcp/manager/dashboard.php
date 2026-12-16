<?php
/** Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
namespace WebMCP;

final class ManagerDashboard
{
    public static function render($modx): string
    {
        if (!$modx->hasPermission('settings')) return '';
        $e = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
        $t = static function ($key) use ($modx,$e) { return $e($modx->lexicon($key)); };
        $settings = ['enabled','contexts','excluded_resources','excluded_templates','include_hidden','enabled_tools'];
        $values=[];
        foreach ($settings as $key) $values[$key]=(string)$modx->getOption('webmcp.'.$key,null,'');
        $list=static function ($s) {return array_values(array_filter(array_map('trim',explode(',',$s)),static function($v){return $v!=='';}));};
        $tools=['get_site_info','get_navigation','search_content','get_page','get_section','get_page_metadata'];
        $contexts=$list($values['contexts']);
        $selected=$list($values['enabled_tools']);
        $validContexts=[];
        $discoveryFailed=false;
        try {
            require_once dirname(__DIR__).'/src/Platform/ModxRepository.php';
            $repo=new \WebMCP\Platform\ModxRepository($modx);
            $validContexts=array_values(array_diff($repo->contextKeys(),['mgr','root']));
        } catch (\Throwable $error) {
            $discoveryFailed=true;
            $modx->log(1,'WebMCP manager: context discovery failed');
        }
        $setting=static function($key) use($values,$e,$t) {
            $value=$values[$key];
            $display=in_array($key,['enabled','include_hidden'],true)?$t($value==='1'?'webmcp_yes':'webmcp_no'):($value===''?$t('webmcp_empty'):$e($value));
            return '<div class="webmcp-setting"><strong>'.$t('setting_webmcp.'.$key).'</strong><p>'.$t('setting_webmcp.'.$key.'_desc').'</p><div class="webmcp-value">'.$t('webmcp_setting_value').': '.$display.'</div></div>';
        };
        $manager=rtrim((string)$modx->getOption('manager_url',null,'/manager/'),'/').'/';
        $html='<div class="webmcp-panel"><h2>WebMCP</h2><p>'.$t('webmcp_intro').'</p><p class="webmcp-notice">'.$t('webmcp_development_notice').'</p>';
        $html.='<nav aria-label="WebMCP">';
        foreach (['overview','content','tools','testing','about'] as $tab) $html.='<a href="#webmcp-'.$tab.'">'.$t('webmcp_'.$tab).'</a>';
        $html.='</nav><section id="webmcp-overview"><h3>'.$t('webmcp_overview').'</h3><p>'.$t('webmcp_status').': <strong>'.$t('webmcp_inactive').'</strong></p>'.$setting('enabled');
        $html.='<p>'.$t('webmcp_settings_hint').'</p><p><a href="'.$e($manager.'?a=system/settings').'">'.$t('webmcp_settings_link').'</a></p></section>';
        $html.='<section id="webmcp-content"><h3>'.$t('webmcp_content').'</h3><p>'.$t('webmcp_detected_contexts_desc').'</p><p>'.$t('webmcp_detected_contexts').': <strong>'.($discoveryFailed?$t('webmcp_discovery_error'):$e(implode(', ',$validContexts))).'</strong></p>';
        foreach (['contexts','excluded_resources','excluded_templates','include_hidden'] as $key) $html.=$setting($key);
        $html.='</section><section id="webmcp-tools"><h3>'.$t('webmcp_tools').'</h3>'.$setting('enabled_tools');
        foreach($tools as $tool) $html.='<div class="webmcp-setting"><strong>'.$t('webmcp_tool_'.$tool).'</strong> <code>'.$e($tool).'</code><p>'.$t('webmcp_tool_'.$tool.'_desc').'</p><p>'.$t(in_array($tool,$selected,true)?'webmcp_yes':'webmcp_no').'</p></div>';
        $html.='</section><section id="webmcp-testing"><h3>'.$t('webmcp_testing').'</h3><p>'.$t('webmcp_testing_intro').'</p>';
        foreach(['webmcp_test_contexts'=>!$discoveryFailed && (bool)array_intersect($contexts,$validContexts),'webmcp_test_tools'=>(bool)array_intersect($selected,$tools)] as $key=>$ok) $html.='<p>'.$t($key).': <strong>'.$t($ok?'webmcp_yes':'webmcp_no').'</strong></p>';
        $html.='<p>'.$t('webmcp_test_runtime').': '.$t('webmcp_not_tested').'</p></section><section id="webmcp-about"><h3>'.$t('webmcp_about').'</h3><p>'.$t('webmcp_author').'</p><p>'.$t('webmcp_licence').'</p><p><a href="https://alex-palochkin.com/">alex-palochkin.com</a> · <a href="https://github.com/rumata-estor/WebMCP">GitHub</a></p></section></div>';
        return $html;
    }
}
