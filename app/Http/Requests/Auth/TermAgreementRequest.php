<?php

/**
 * Class TermAgreementRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\User\TermsHandler;

/**
 * Class TermAgreementRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TermAgreementRequest extends FormRequest
{
    public function rules(TermsHandler $terms): array
    {
        $rules = [
            'agree' => [
                'sometimes',
                'accepted',
            ],
        ];

        foreach ($terms->fetchEnabled() as $term) {
            $rules[$term->id] = [
                $term->isRequire() ? 'bail' : 'sometimes',
                'accepted',
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            '*.accepted' => xe_trans('xe::pleaseAcceptRequireTerms'),
        ];
    }
}
