<?php
/** Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
require __DIR__ . '/bootstrap.php';
$package = $modx->getObject($packageClass, ['signature' => $signature]);
if (!$package) {
    $package = $modx->newObject($packageClass);
    $parts = explode('.', PKG_VERSION);
    // Set the non-generated primary key explicitly: xPDO fromArray skips
    // primary keys by default. Follow the established MODX MCP installer.
    $fields = [
        'signature' => $signature,
        'state' => 1,
        'created' => date('Y-m-d H:i:s'),
        'workspace' => 1,
        'package_name' => $packageName,
        'version_major' => (int)$parts[0],
        'version_minor' => (int)$parts[1],
        'version_patch' => (int)$parts[2],
        'release' => 'beta',
        'release_index' => 1,
    ];
    foreach ($fields as $key => $value) {
        $package->set($key, $value);
    }
    if ($package->get('signature') !== $signature) {
        throw new RuntimeException('Package signature was not assigned');
    }
    if (!$package->save()) throw new RuntimeException('Package record failed: ' . $signature);
}
if (!$package->install()) throw new RuntimeException('Install failed');
if (!$modx->getObject($namespaceClass, ['name'=>PKG_NAMESPACE])) throw new RuntimeException('Namespace missing');
foreach (['LICENSE','ADDITIONAL-TERMS.md','README.md'] as $file) {
    if (!is_file(MODX_CORE_PATH . 'components/webmcp/' . $file)) throw new RuntimeException('Missing installed file: ' . $file);
}
if (!is_file(MODX_ASSETS_PATH . 'components/webmcp/README.md')) throw new RuntimeException('Assets missing');
if (!is_file(MODX_ASSETS_PATH . 'components/webmcp/js/runtime.mjs')) throw new RuntimeException('Browser adapter missing');
$prefix = $platform === 'modx3' ? 'MODX\\Revolution\\' : '';
foreach (require __DIR__.'/data/settings.php' as $name=>$definition) {
    $setting=$modx->getObject($prefix.'modSystemSetting',['key'=>'webmcp.'.$name]);
    if (!$setting || (string)$setting->get('value')!==$definition[0]) throw new RuntimeException('Setting missing or incorrect: '.$name);
}
if (!$modx->getObject($prefix.'modMenu',['text'=>'webmcp'])) throw new RuntimeException('Manager menu missing');
foreach (['lexicon/en/default.inc.php','lexicon/ru/default.inc.php','controllers/index.class.php','manager/dashboard.php'] as $path) {
    if (!is_file(MODX_CORE_PATH.'components/webmcp/'.$path)) throw new RuntimeException('Manager file missing: '.$path);
}
foreach (glob(dirname(__DIR__).'/packages/core/src/*.php') as $source) {
    $installed=MODX_CORE_PATH.'components/webmcp/src/'.basename($source);
    if (!is_file($installed) || hash_file('sha256',$source)!==hash_file('sha256',$installed)) {
        throw new RuntimeException('Independent core mismatch: '.basename($source));
    }
}
if (hash_file('sha256',dirname(__DIR__).'/packages/browser/runtime.mjs') !==
    hash_file('sha256',MODX_ASSETS_PATH.'components/webmcp/js/runtime.mjs')) {
    throw new RuntimeException('Independent browser runtime mismatch');
}
if (hash_file('sha256',dirname(__DIR__).'/packages/core/bootstrap.php') !==
    hash_file('sha256',MODX_CORE_PATH.'components/webmcp/bootstrap.php')) {
    throw new RuntimeException('Independent bootstrap mismatch');
}
echo "INSTALL_OK\n";
if (!$package->uninstall()) throw new RuntimeException('Uninstall failed');
if ($modx->getObject($namespaceClass, ['name'=>PKG_NAMESPACE]) || file_exists(MODX_CORE_PATH . 'components/webmcp/README.md') || file_exists(MODX_ASSETS_PATH . 'components/webmcp/README.md')) throw new RuntimeException('Uninstall left component files or namespace');
if (file_exists(MODX_ASSETS_PATH . 'components/webmcp/js/runtime.mjs')) throw new RuntimeException('Uninstall left browser adapter');
if ($modx->getCount($prefix.'modSystemSetting',['namespace'=>'webmcp']) || $modx->getObject($prefix.'modMenu',['text'=>'webmcp'])) throw new RuntimeException('Uninstall left manager objects');
echo "UNINSTALL_OK\n";
