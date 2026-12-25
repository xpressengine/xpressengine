<?php

/**
 * This file defines composer.php.
 *
 * @category    Bootstrap
 * @package     Bootstrap
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

use Composer\Console\Application as ComposerApplication;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\StreamOutput;
use Xpressengine\Installer\XpressengineInstaller;
use Xpressengine\Plugin\Composer\Composer;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

// 인증 정보는 명령행이나 환경 변수에 노출하지 않는다.
$job = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
define('__RUN_IN_ARTISAN__', true);

if ($job['skipPlugin']) {
    define('__XE_PLUGIN_SKIP__', true);
}

require dirname(__DIR__).'/vendor/autoload.php';
require __DIR__.'/app.php';

Composer::setPackagistToken($job['token']);
$input = new ArrayInput($job['inputs']);
$input->setInteractive(false);
$composer = new ComposerApplication();
$composer->setAutoExit(false);
$code = $composer->run($input, new StreamOutput(STDERR, $job['verbosity']));

if ($code === 0 && $job['resultPath'] !== null) {
    $result = json_encode([
        XpressengineInstaller::$changed,
        XpressengineInstaller::$failed,
    ], JSON_THROW_ON_ERROR);

    if (file_put_contents($job['resultPath'], $result) !== strlen($result)) {
        throw new RuntimeException('Cannot write Composer installation results.');
    }
}

exit($code);
