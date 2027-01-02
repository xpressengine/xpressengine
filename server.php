<?php

/**
 * This file defines server.php.
 *
 * @category    Xpressengine
 * @package     Xpressengine
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
$publicPath = getcwd();

$requestPath = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
$uri = rawurldecode($requestPath);

// XE uses the project root instead of Laravel's public/ directory.
$path = strtolower($uri);
$isUpload = str_starts_with($path, '/storage/app/public/');

if ($isUpload && preg_match('~(?:/\.|\.(?:php[0-9]*|phps|pht|phtml?|phar)(?:[./]|$))~', $path)) {
    http_response_code(404);

    return;
}

$isPublicAsset = str_starts_with($path, '/assets/')
    || str_starts_with($path, '/plugins/')
    || $isUpload;

$isPublicRootFile = $path === '/favicon.ico'
    || $path === '/robots.txt'
    || preg_match('~^/[a-z0-9]+\.html?\z~', $path);

// Never delegate dot segments, hidden files, malformed paths or PHP scripts.
$isRestricted = str_contains($uri, '/.')
    || str_contains($uri, '\\')
    || str_contains($uri, "\0")
    || str_ends_with($path, '.php');

if (
    (
        $isPublicAsset
        || $isPublicRootFile
    )
    && ! $isRestricted
    && is_file($publicPath.$uri)
) {
    return false;
}

$formattedDateTime = date('D M j H:i:s Y');

$requestMethod = $_SERVER['REQUEST_METHOD'];
$remoteAddress = $_SERVER['REMOTE_ADDR'].':'.$_SERVER['REMOTE_PORT'];

$record = "[{$formattedDateTime}] {$remoteAddress} [{$requestMethod}] URI: {$uri}";
file_put_contents('php://stdout', addcslashes($record, "\0..\37\177")."\n");

require_once $publicPath.'/index.php';
