<?php

/**
 * This file defines captcha-router.php.
 *
 * @category    Local
 * @package     Tests\Local
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

// Local protocol fixture only; never mounted by the application or sent real credentials.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
header('Content-Type: application/json');

if ($path === '/health') {
    echo json_encode(['status' => 'ready']);

    return;
}

if ($path === '/google') {
    $token = $_POST['response'] ?? '';

    if ($token === 'malformed') {
        echo '{not-json';
    } else {
        echo json_encode([
            'success' => $token === 'valid' || $token === 'wrong-host',
            'hostname' => $token === 'wrong-host' ? 'other.example.test' : 'captcha.example.test',
            'error-codes' => $token === 'invalid' ? ['invalid-input-response'] : [],
        ]);
    }

    return;
}

http_response_code(404);
echo json_encode(['error' => 'Unknown local protocol route']);
