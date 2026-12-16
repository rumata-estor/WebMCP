<?php
/** Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit(1); }
require_once __DIR__ . '/build.config.php';
$platform = getenv('WEBMCP_PLATFORM');
$config = getenv('MODX_CONFIG_CORE');
$documentRoot = getenv('MODX_DOCUMENT_ROOT');
if (!in_array($platform, ['modx2', 'modx3'], true) || !$config || !is_file($config) || !$documentRoot || !is_dir($documentRoot)) {
    throw new RuntimeException('Explicit platform and disposable MODX paths required.');
}
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
require_once $config;
[$modx, $builderClass, $packageClass, $namespaceClass, $fileVehicle, $requires, $packageName] = require __DIR__ . '/platform/' . $platform . '.php';
$version = $modx->getVersionData()['full_version'];
if (($platform === 'modx2' && !preg_match('/^2\.8\./', $version)) || ($platform === 'modx3' && !preg_match('/^3\./', $version))) {
    throw new RuntimeException('MODX platform mismatch: ' . $version);
}
$signature = strtolower($packageName) . '-' . PKG_VERSION . '-' . PKG_RELEASE;
