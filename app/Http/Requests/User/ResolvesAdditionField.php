<?php

/**
 * Trait ResolvesAdditionField
 *
 * @category    Http
 * @package     App\Http\Requests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\User;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\DynamicField\AbstractType;
use Xpressengine\DynamicField\DynamicFieldHandler;

/**
 * Trait ResolvesAdditionField
 *
 * @category    Http
 * @package     App\Http\Requests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait ResolvesAdditionField
{
    private function additionField(string $field): AbstractType
    {
        $type = app(DynamicFieldHandler::class)->get('user', $field);

        if ($type === null || ! $type->isEnabled() || $type->getConfig()->get('id') !== $field) {
            throw new NotFoundHttpException();
        }

        return $type;
    }
}
