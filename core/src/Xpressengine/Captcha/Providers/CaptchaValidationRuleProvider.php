<?php

/**
 * Class CaptchaValidationRuleProvider
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\Providers;

use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Captcha\Rules\CaptchaVerificationRule;

/**
 * Class CaptchaValidationRuleProvider
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CaptchaValidationRuleProvider extends ServiceProvider
{
    private const string RULE_NAME = 'xe_captcha';

    public function boot(): void
    {
        $this->callAfterResolving(
            'validator',
            function (ValidationFactory $validator): void {
                $validator->extendImplicit(self::RULE_NAME, function (string $attribute, mixed $value, array $parameters): bool {
                    $valid = true;
                    CaptchaVerificationRule::make($this->resolveDriverName($parameters))->validate(
                        $attribute,
                        $value,
                        function () use (&$valid): void {
                            $valid = false;
                        },
                    );

                    return $valid;
                }, xe_trans('xe::msgFailToPassCAPTCHA'));
            },
        );
    }

    private function resolveDriverName(array $parameters): ?string
    {
        $driverName = $parameters[0] ?? null;

        if (! is_string($driverName) || $driverName === '') {
            return null;
        }

        return $driverName;
    }
}
