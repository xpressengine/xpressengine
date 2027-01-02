<?php

/**
 * Class InstallationRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Install
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Install;

use Illuminate\Foundation\Http\FormRequest;
use LogicException;

/**
 * Class InstallationRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Install
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class InstallationRequest extends FormRequest
{
    protected const array DATABASE_RULES = [
        'database_driver' => [
            'nullable',
            'string',
            'in:mysql,cubrid',
        ],
        'database_host' => [
            'nullable',
            'string',
            'max:255',
            'not_regex:/[;\x00]/',
        ],
        'database_port' => [
            'bail',
            'nullable',
            'integer',
            'between:1,65535',
        ],
        'database_name' => [
            'required',
            'string',
            'max:64',
            'not_regex:/[;\x00]/',
        ],
        'database_user_name' => [
            'nullable',
            'string',
            'max:255',
        ],
        'database_charset' => [
            'nullable',
            'string',
            'regex:/^[A-Za-z0-9_]{1,64}$/D',
        ],
    ];

    public function authorize(): bool
    {
        if ($this->isInstalled()) {
            return false;
        }

        $expected = config('app.install_token');
        $provided = $this->getInputSource()->all()['install_token'] ?? null;

        return is_string($expected)
            && preg_match('/\A[0-9a-f]{64}\z/i', $expected) === 1
            && is_string($provided)
            && hash_equals($expected, $provided);
    }

    public function isInstalled(): bool
    {
        $app = app();

        if (! $app instanceof \Xpressengine\Foundation\Application) {
            throw new LogicException('Installation requires an Xpressengine application instance.');
        }

        return file_exists($app->getInstalledPath());
    }
}
