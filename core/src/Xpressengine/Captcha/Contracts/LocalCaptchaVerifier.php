<?php

/**
 * Interface LocalCaptchaVerifier
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

declare(strict_types=1);

namespace Xpressengine\Captcha\Contracts;

use Illuminate\Http\Request;

interface LocalCaptchaVerifier
{
    public function available(): bool;

    public function verify(Request $request, string $inputName, string $configName): bool;
}
