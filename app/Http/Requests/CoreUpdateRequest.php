<?php

/**
 * Class CoreUpdateRequest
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

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Foundation\Operator;

/**
 * Class CoreUpdateRequest
 *
 * @category    Http
 * @package     App\Http\Requests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CoreUpdateRequest extends FormRequest
{
    public function version(): string
    {
        return $this->validated('version');
    }

    public function shouldSkipDownload(): bool
    {
        return $this->validated('skip-download');
    }

    public function shouldSkipComposer(): bool
    {
        return $this->validated('skip-composer');
    }

    public function authorize(Operator $operator): bool
    {
        if ($operator->isLocked()) {
            throw new HttpException(422, xe_trans('xe::alreadyProceeding'));
        }

        return config('xe.settings.use_core_web_update') || $this->input('use_core_web_update') === 'Y';
    }

    public function validationData(): array
    {
        return [
            'version' => $this->input('version') ?: __XE_VERSION__,
            'skip-download' => $this->input('skip-download') === 'Y',
            'skip-composer' => $this->input('skip-composer') === 'Y',
        ];
    }

    public function rules(): array
    {
        return [
            'version' => [
                'required',
                'string',
            ],
            'skip-download' => [
                'boolean',
            ],
            'skip-composer' => [
                'boolean',
            ],
        ];
    }

    protected function failedAuthorization(): never
    {
        throw new HttpResponseException(back()->with('alert', [
            'type' => 'danger',
            'message' => xe_trans('xe::adminSiteDisableCoreWebUpdate'),
        ]));
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(back()->with('alert', [
            'type' => 'danger',
            'message' => xe_trans('xe::unknownVersion', ['ver' => '']),
        ]));
    }
}
