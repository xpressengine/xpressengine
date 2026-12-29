<?php

/**
 * Class Captcha
 *
 * @category    UIObjects
 * @package     Xpressengine\Captcha\UIObjects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\UIObjects;

use Xpressengine\Captcha\Facades\Captcha as CaptchaFacade;
use Xpressengine\UIObject\AbstractUIObject;
use Xpressengine\UIObject\Exceptions\UnexpectedUIObjectException;
use Xpressengine\UIObject\UIObjectHandler;

/**
 * Class Captcha
 *
 * @category    UIObjects
 * @package     App\UIObjects\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Captcha extends AbstractUIObject
{
    protected static string $id = 'uiobject/xpressengine@captcha';

    public static function make(array $arguments): self
    {
        $uiObjectHandler = app(UIObjectHandler::class);
        $uiObject = $uiObjectHandler->create(self::$id, $arguments);

        if (! $uiObject instanceof self) {
            throw new UnexpectedUIObjectException(
                expectedClass: self::class,
                uiObjectId: self::$id,
            );
        }

        return $uiObject;
    }

    public function render(): string
    {
        $driverName = $this->resolveDriverName();
        $this->template = CaptchaFacade::render($driverName);

        return parent::render();
    }

    private function resolveDriverName(): ?string
    {
        $driverName = $this->arguments['driver'] ?? null;

        return is_string($driverName) && $driverName !== '' ? $driverName : null;
    }
}
