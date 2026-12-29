<?php

/**
 * Class UpdateSettingsRequest
 *
 * @category    Http
 * @package     App\Http\Requests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Storage\Rules\StorageFileUploadRule;

/**
 * Class UpdateSettingsRequest
 *
 * @category    Http
 * @package     App\Http\Requests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UpdateSettingsRequest extends FormRequest
{
    private const int FAVICON_MAX_KILOBYTES = 9_765;

    public function defaultSettings(): array
    {
        return $this->only('site_title') + $this->safe()->only('favicon');
    }

    public function siteAddress(): mixed
    {
        return $this->validated('site_address');
    }

    public function seoSettings(): array
    {
        return $this->only(['mainTitle', 'subTitle', 'description', 'keywords'])
            + $this->safe()->only('siteImage');
    }

    public function webmasterSettings(): array
    {
        return $this->only(['webmasterName', 'webmasterEmail']);
    }

    public function pluginInstallSettings(): array
    {
        return $this->only(['site_token', 'composer_home']);
    }

    public function loginCaptchaSetting(): mixed
    {
        return $this->only('useCaptcha')['useCaptcha'] ?? null;
    }

    public function rules(): array
    {
        return [
            'site_address' => [
                'required',
            ],
            'siteImage' => [
                'nullable',
                'file',
                'image',
                'max:'.self::FAVICON_MAX_KILOBYTES,
                StorageFileUploadRule::make(),
            ],
            'favicon' => $this->hasFile('favicon') ? [
                'file',
                'mimes:ico,png,jpg,jpeg',
                'max:'.self::FAVICON_MAX_KILOBYTES,
                StorageFileUploadRule::make(),
            ] : [
                'sometimes',
            ],
        ];
    }
}
