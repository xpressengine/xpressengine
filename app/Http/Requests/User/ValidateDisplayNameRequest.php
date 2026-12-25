<?php

/**
 * Class ValidateDisplayNameRequest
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
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Xpressengine\User\Exceptions\DisplayNameAlreadyExistsException;
use Xpressengine\User\Exceptions\InvalidDisplayNameException;
use Xpressengine\User\UserHandler;

/**
 * Class ValidateDisplayNameRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ValidateDisplayNameRequest extends FormRequest
{
    public function displayName(): string
    {
        return $this->validated('display_name') ?? '';
    }

    public function validationData(): array
    {
        $name = $this->input('display_name') ?? $this->input('name');

        return [
            'display_name' => is_string($name) ? trim($name) : $name,
        ];
    }

    public function rules(): array
    {
        return [
            'display_name' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function availabilityError(UserHandler $handler): ?string
    {
        try {
            $handler->validateDisplayName($this->displayName(), $this->user());
        } catch (DisplayNameAlreadyExistsException $e) {
            return $e->getMessage();
        } catch (InvalidDisplayNameException) {
            return 'xe::invalidDisplayName';
        } catch (ValidationException $exception) {
            return Arr::first($exception->errors()['display_name']);
        }

        return null;
    }
}
