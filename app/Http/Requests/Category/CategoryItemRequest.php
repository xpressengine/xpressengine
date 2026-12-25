<?php

/**
 * Class CategoryItemRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Category;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Xpressengine\Support\Exceptions\InvalidArgumentHttpException;

/**
 * Class CategoryItemRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class CategoryItemRequest extends FormRequest
{
    public function itemId(): int|string|float|bool|null
    {
        return $this->validated('id');
    }

    /**
     * @throws InvalidArgumentHttpException
     * @throws ValidationException
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($validator->errors()->has('id')) {
            throw new InvalidArgumentHttpException();
        }

        parent::failedValidation($validator);
    }
}
