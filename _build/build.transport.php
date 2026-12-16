<?php
/** Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
require __DIR__ . '/bootstrap.php';
$root = dirname(__DIR__);
$existing = $modx->getObject($packageClass, ['signature' => $signature]);
if ($existing && $existing->get('installed')) {
    throw new RuntimeException('Use a clean disposable build installation.');
}
$stage = sys_get_temp_dir() . '/webmcp-stage-' . bin2hex(random_bytes(8));
mkdir($stage . '/core/webmcp', 0700, true);
mkdir($stage . '/assets/webmcp', 0700, true);
function copyTree($source, $target) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $entry) {
        if ($entry->isLink()) { throw new RuntimeException('Symlink in component source'); }
        $dest = $target . '/' . substr($entry->getPathname(), strlen($source) + 1);
        if ($entry->isDir()) { if (!mkdir($dest, 0755) && !is_dir($dest)) throw new RuntimeException('mkdir failed'); }
        elseif (!copy($entry->getPathname(), $dest)) { throw new RuntimeException('copy failed'); }
    }
}
copyTree($root . '/core/components/webmcp', $stage . '/core/webmcp');
copyTree($root . '/assets/components/webmcp', $stage . '/assets/webmcp');
// Ship the exact same independent source in both native transports.
copyTree($root . '/packages/core/src', $stage . '/core/webmcp/src');
if (!copy($root . '/packages/core/bootstrap.php', $stage . '/core/webmcp/bootstrap.php')) throw new RuntimeException('Independent bootstrap staging failed');
if (!is_dir($stage . '/assets/webmcp/js')) mkdir($stage . '/assets/webmcp/js', 0755, true);
if (!copy($root . '/packages/browser/runtime.mjs', $stage . '/assets/webmcp/js/runtime.mjs')) {
    throw new RuntimeException('Browser runtime staging failed');
}

if ($platform === 'modx2') {
    if (!copy(__DIR__ . '/platform/modx2/overlay/core/components/webmcp/controllers/index.class.php',
        $stage . '/core/webmcp/controllers/index.class.php')) throw new RuntimeException('Manager overlay failed');
}

foreach (['LICENSE', 'ADDITIONAL-TERMS.md', 'CHANGELOG.md', 'SECURITY.md', 'SECURITY-REVIEW.md'] as $name) {
    if (!copy($root . '/' . $name, $stage . '/core/webmcp/' . $name)) throw new RuntimeException('Missing legal/build metadata');
}
$builder = new $builderClass($modx);
$builder->createPackage($packageName, PKG_VERSION, PKG_RELEASE);
$builder->registerNamespace(PKG_NAMESPACE, false, true, '{core_path}components/webmcp/', '{assets_path}components/webmcp/');
// Native system settings and Components menu; preserve administrator values on upgrade.
$prefix = $platform === 'modx3' ? 'MODX\\Revolution\\' : '';
$transport = $platform === 'modx3' ? \xPDO\Transport\xPDOTransport::class : 'xPDOTransport';
foreach (require __DIR__ . '/data/settings.php' as $name => $definition) {
    $setting = $modx->newObject($prefix . 'modSystemSetting');
    foreach (['key'=>'webmcp.'.$name,'value'=>$definition[0],'xtype'=>$definition[1],'namespace'=>'webmcp','area'=>'webmcp'] as $key=>$value) $setting->set($key,$value);
    $vehicle = $builder->createVehicle($setting, [
        $transport::UNIQUE_KEY=>'key', $transport::PRESERVE_KEYS=>true, $transport::UPDATE_OBJECT=>false,
    ]);
    if (!$vehicle) throw new RuntimeException('Setting vehicle failed');
    $builder->putVehicle($vehicle);
}
$menu = $modx->newObject($prefix . 'modMenu');
foreach (['text'=>'webmcp','parent'=>'components','description'=>'webmcp_menu_desc','menuindex'=>0,'namespace'=>'webmcp','action'=>'index','handler'=>'','params'=>'','icon'=>''] as $key=>$value) $menu->set($key,$value);
$vehicle = $builder->createVehicle($menu, [
    $transport::UNIQUE_KEY=>'text', $transport::PRESERVE_KEYS=>true, $transport::UPDATE_OBJECT=>true,
]);
if (!$vehicle) throw new RuntimeException('Manager menu vehicle failed');
$builder->putVehicle($vehicle);
foreach (['core' => 'MODX_CORE_PATH', 'assets' => 'MODX_ASSETS_PATH'] as $folder => $constant) {
    $vehicle = $builder->createVehicle(['source' => $stage . '/' . $folder . '/webmcp', 'target' => "return " . $constant . " . 'components/';"], [
        'vehicle_class' => $fileVehicle, 'new_file_permissions' => '0644', 'new_folder_permissions' => '0755',
    ]);
    if (!$vehicle) throw new RuntimeException('Cannot create file vehicle');
    $builder->putVehicle($vehicle);
}
$builder->setPackageAttributes([
    'license' => file_get_contents($root . '/LICENSE') . "\n\n" . file_get_contents($root . '/ADDITIONAL-TERMS.md'),
    'readme' => file_get_contents($root . '/README.md'),
    'changelog' => file_get_contents($root . '/CHANGELOG.md'),
    'requires' => ['modx' => $requires],
]);
$builder->pack();
$archive = MODX_CORE_PATH . 'packages/' . $signature . '.transport.zip';
if (!is_file($archive) || !filesize($archive)) throw new RuntimeException('Transport missing: ' . $archive);
$unpacked = MODX_CORE_PATH . 'packages/' . $signature;
if (is_dir($unpacked) && !is_link($unpacked)) $modx->getCacheManager()->deleteTree($unpacked, ['deleteTop' => true, 'skipDirs' => false, 'extensions' => []]);
echo "BUILT $archive\n";
