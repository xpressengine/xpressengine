<?php

use Xpressengine\Foundation\CoreUpdateRecovery;

require_once dirname(__DIR__).'/core/src/Xpressengine/Foundation/Operations/OperationId.php';
require_once dirname(__DIR__).'/core/src/Xpressengine/Foundation/CoreUpdateRecovery.php';

(new CoreUpdateRecovery(dirname(__DIR__), dirname(__DIR__).'/storage/app'))->restoreMissingVendor();
