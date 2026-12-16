<?php
/** Originally developed by Alexander Palochkin. Copyright (c) 2026.
 * GPLv3 with Section 7(b) attribution; see LICENSE and ADDITIONAL-TERMS.md.
 */
require_once MODX_CORE_PATH . 'model/modx/modx.class.php';
$modx = new modX();
$modx->initialize('mgr');
$modx->loadClass('transport.modPackageBuilder', '', false, true);
return [$modx, 'modPackageBuilder', 'transport.modTransportPackage', 'modNamespace', 'xPDOFileVehicle', '>=2.8.0,<3.0.0', 'MODX2WebMCP'];
