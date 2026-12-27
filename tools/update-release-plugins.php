<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Plugin\PluginHandler;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if ($argc > 2 || ($argc === 2 && $argv[1] !== '--apply')) {
    fwrite(STDERR, "Usage: php tools/update-release-plugins.php [--apply]\n");
    exit(2);
}

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if ($app->getInstalledVersion() !== __XE_VERSION__) {
    throw new RuntimeException('Complete the core update before updating plugins.');
}

$handler = $app->make(PluginHandler::class);
$lock = json_decode(file_get_contents($root.'/composer.lock'), true, 512, JSON_THROW_ON_ERROR);
$pins = array_column($lock['packages'], 'version', 'name');
$updates = [];
foreach (['ckeditor', 'comment', 'board', 'page', 'banner', 'claim', 'news_client', 'together', 'widget_page', 'demo_import'] as $id) {
    $plugin = $handler->getPlugin($id);
    if ($plugin === null || $plugin->getStatus() !== PluginHandler::STATUS_ACTIVATED) {
        continue;
    }
    $old = $plugin->getInstalledVersion();
    $version = $plugin->getVersion();
    if ($old === null || $version !== ($pins['xpressengine-plugin/'.$id] ?? null) || is_link($root.'/plugins/'.$id)) {
        throw new RuntimeException("Review the installed version and source of $id before proceeding.");
    }
    if (version_compare($old, $version, '<')) {
        echo "$id: $old -> $version\n";
        $updates[] = $id;
    }
}
if ($argc === 2 && $updates !== []) {
    try {
        foreach ($updates as $id) {
            $handler->updatePlugin($id);
            echo "Updated: $id\n";
        }
    } finally {
        $app->make(InterceptionHandler::class)->clearProxies();
    }
}
