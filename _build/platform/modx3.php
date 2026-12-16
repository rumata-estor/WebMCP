<?php
/** Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
require_once MODX_CORE_PATH . 'vendor/autoload.php';
$modx = \MODX\Revolution\modX::getInstance();
$modx->initialize('mgr');
return [$modx, \MODX\Revolution\Transport\modPackageBuilder::class, \MODX\Revolution\Transport\modTransportPackage::class, \MODX\Revolution\modNamespace::class, \xPDO\Transport\xPDOFileVehicle::class, '>=3.0.0,<4.0.0', 'MODX3WebMCP'];
