<?php

declare(strict_types=1);

// Runs before vendor/autoload.php exists. Never rewrite custom constraints or composer.user.json.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if ($argc > 2 || ($argc === 2 && $argv[1] !== '--apply')) {
    fwrite(STDERR, "Usage: php tools/align-release-plugins.php [--apply]\n");
    exit(2);
}

$root = dirname(__DIR__);
$file = $root.'/storage/app/composer.plugins.json';
$installed = trim((string) file_get_contents($root.'/storage/app/installed'));
if (! in_array($installed, ['3.1.2', '3.1.3'], true) || ! is_file($file) || is_link($file)) {
    throw new RuntimeException('Expected a 3.1.2 or 3.1.3 installation with a regular plugin manifest.');
}

$raw = file_get_contents($file);
$manifest = json_decode($raw, false, 512, JSON_THROW_ON_ERROR);
$lock = json_decode(file_get_contents($root.'/composer.lock'), true, 512, JSON_THROW_ON_ERROR);
$pins = array_column($lock['packages'], 'version', 'name');
$changes = 0;
foreach (['banner', 'board', 'ckeditor', 'claim', 'comment', 'demo_import', 'news_client', 'page', 'together', 'widget_page'] as $id) {
    $name = 'xpressengine-plugin/'.$id;
    $old = $manifest->require->{$name} ?? null;
    $new = $pins[$name] ?? null;
    if (! is_string($old) || ! is_string($new) || ! preg_match('/^\d+\.\d+\.\d+$/D', $old)
        || ! version_compare($old, $new, '<') || isset($manifest->replace->{$name}) || is_dir($root.'/privates/'.$id)) {
        continue;
    }
    echo "$name: $old -> $new\n";
    $manifest->require->{$name} = $new;
    ++$changes;
}

echo "$changes changes.\n";
if ($changes === 0 || $argc === 1) {
    exit;
}

$updated = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
$backup = fopen($file.'.before-3.2.6', 'xb');
if (! $backup || fwrite($backup, $raw) !== strlen($raw) || ! fclose($backup)) {
    throw new RuntimeException('Cannot save the original manifest. Check the backup before retrying.');
}
$tmp = tempnam(dirname($file), 'release-');
try {
    if (file_put_contents($tmp, $updated) !== strlen($updated) || ! chmod($tmp, fileperms($file) & 0777)
        || file_get_contents($file) !== $raw || ! rename($tmp, $file)) {
        throw new RuntimeException('Could not safely replace the plugin manifest.');
    }
} finally {
    if (is_file($tmp)) {
        unlink($tmp);
    }
}
