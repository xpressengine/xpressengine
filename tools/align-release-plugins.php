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
$legacy = in_array($installed, ['3.1.2', '3.1.3'], true);
$early32 = in_array($installed, ['3.2.4', '3.2.5'], true);
if ((! $legacy && ! $early32 && ! in_array($installed, ['3.2.6', '3.2.7'], true)) || ! is_file($file) || is_link($file)) {
    throw new RuntimeException('Expected a 3.1.2, 3.1.3, 3.2.4, 3.2.5, 3.2.6 or 3.2.7 installation with a regular plugin manifest.');
}

// The 3.2.4 and 3.2.5 release ZIPs shipped identical storage/app/composer.plugins.json pins.
$defaults = [
    'banner' => $early32 ? '1.0.7' : '1.0.9',
    'board' => $early32 ? '1.0.16' : '1.0.21',
    'ckeditor' => $early32 ? '1.1.0' : '1.1.1',
    'claim' => '1.0.4',
    'comment' => $early32 ? '1.0.6' : '1.0.8',
    'demo_import' => $early32 ? '1.0.3' : '1.0.4',
    'news_client' => '1.1.0',
    'page' => $early32 ? '1.0.5' : '1.0.7',
    'together' => $early32 ? '1.0.6' : '1.0.8',
    'widget_page' => '1.0.2',
];
if ($installed === '3.2.7') {
    $defaults = [
        'board' => '1.0.28',
        'ckeditor' => '1.1.4',
        'claim' => '1.0.9',
        'comment' => '1.0.13',
        'news_client' => '1.1.1',
        'page' => '1.0.9',
    ] + $defaults;
}

$raw = file_get_contents($file);
$manifest = json_decode($raw, false, 512, JSON_THROW_ON_ERROR);
$lock = json_decode(file_get_contents($root.'/composer.lock'), true, 512, JSON_THROW_ON_ERROR);
$packages = array_column($lock['packages'], null, 'name');
$userFile = $root.'/composer.user.json';
$user = is_file($userFile) ? json_decode(file_get_contents($userFile), true, 512, JSON_THROW_ON_ERROR) : [];
$custom = ($user['require'] ?? []) + ($user['replace'] ?? []) + ($user['provide'] ?? []) + ($user['conflict'] ?? []);
foreach (glob($root.'/privates/*/composer.json') as $path) {
    $private = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    $custom += ($private['replace'] ?? []) + ($private['provide'] ?? []);
    if (isset($private['name'])) {
        $custom[$private['name']] = true;
    }
}

$changes = 0;
foreach ($defaults as $id => $default) {
    $name = 'xpressengine-plugin/'.$id;
    $old = $manifest->require->{$name} ?? null;
    $new = $packages[$name]['version'] ?? null;
    if ($old === null || $old === $new) {
        continue;
    }
    if ((! $legacy && $old !== $default)
        || ! is_string($old) || ! preg_match('/^\d+\.\d+\.\d+$/D', $old)
        || ! is_string($new) || ! preg_match('/^\d+\.\d+\.\d+$/D', $new)
        || ! version_compare($old, $new, '<') || isset($custom[$name]) || isset($manifest->replace->{$name})
        || ($packages[$name]['dist']['type'] ?? null) === 'path'
        || is_dir($root.'/privates/'.$id) || is_link($root.'/plugins/'.$id) || is_dir($root.'/plugins/'.$id.'/vendor')) {
        echo "Manual review: $name\n";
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
$backup = fopen($file.'.before-3.2.7', 'xb');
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
