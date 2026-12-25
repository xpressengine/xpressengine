<?php

/**
 * Class ShowSettingsRequest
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

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\User\UserHandler;

/**
 * Class ShowSettingsRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ShowSettingsRequest extends FormRequest
{
    public readonly array $sections;

    protected function prepareForValidation(): void
    {
        $this->sections = UserHandler::getSettingsSections();

        if (! isset($this->sections[$this->route('section', 'settings')])) {
            throw new NotFoundHttpException();
        }
    }
}
