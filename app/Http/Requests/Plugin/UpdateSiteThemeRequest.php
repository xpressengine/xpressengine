<?php

/**
 * Class UpdateSiteThemeRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class UpdateSiteThemeRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UpdateSiteThemeRequest extends FormRequest
{
    public function desktopThemeId(): ?string
    {
        return $this->validated('theme_desktop');
    }

    public function mobileThemeId(): ?string
    {
        return $this->validated('theme_mobile');
    }

    public function rules(): array
    {
        return [
            'theme_desktop' => [
                'present',
                'nullable',
                'string',
            ],
            'theme_mobile' => [
                'present',
                'nullable',
                'string',
            ],
        ];
    }
}
