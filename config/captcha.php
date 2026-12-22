<?php

/**
 * This file defines captcha.php.
 *
 * @category    Config
 * @package     Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

return [
    // Keep verification enabled unless explicitly disabled for a test environment.
    'disable' => env('CAPTCHA_DISABLE', false),

    'xe' => [
        'driver' => env('XE_CAPTCHA_DRIVER', env('CAPTCHA_DEFAULT_DRIVER', 'google')),
        'apis' => [
            'google' => [
                'siteKey' => env('XE_CAPTCHA_GOOGLE_SITE_KEY', env('CAPTCHA_APIS_GOOGLE_SITEKEY')),
                'secretKey' => env('XE_CAPTCHA_GOOGLE_SECRET_KEY', env('CAPTCHA_APIS_GOOGLE_SECRET')),
            ],
            'naver' => [
                'clientId' => env('XE_CAPTCHA_NAVER_CLIENT_ID', env('CAPTCHA_APIS_NAVER_CLIENT_ID')),
                'clientSecret' => env('XE_CAPTCHA_NAVER_CLIENT_SECRET', env('CAPTCHA_APIS_NAVER_SECRET')),
            ],
        ],
    ],
];
