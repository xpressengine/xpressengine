<?php

/**
 * Class SaveMenuRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class SaveMenuRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SaveMenuRequest extends FormRequest
{
    public function desktopTheme(): mixed
    {
        return $this->validated('theme_desktop');
    }

    public function mobileTheme(): mixed
    {
        return $this->validated('theme_mobile');
    }

    public function menuTitle(): mixed
    {
        return $this->validated('menuTitle');
    }

    public function description(): mixed
    {
        return $this->input('menuDescription');
    }

    public function siteKey(): mixed
    {
        return $this->input('siteKey');
    }

    public function rules(): array
    {
        return [
            'menuTitle' => [
                'required',
            ],
            'theme_desktop' => [
                'required',
            ],
            'theme_mobile' => [
                'required',
            ],
        ];
    }
}
