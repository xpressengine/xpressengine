<?php

/**
 * Class SaveTermsRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\User\TermsHandler;

/**
 * Class SaveTermsRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SaveTermsRequest extends FormRequest
{
    private mixed $term = null;

    public function title(): mixed
    {
        return $this->validated('title');
    }

    public function description(): mixed
    {
        return $this->input('description');
    }

    public function content(): mixed
    {
        return $this->input('content');
    }

    public function isRequired(): bool
    {
        return $this->input('is_require') === 'require';
    }

    protected function prepareForValidation(): void
    {
        $id = $this->route('id');

        if ($id !== null && ! ($this->term = app(TermsHandler::class)->find($id))) {
            throw new HttpException(422, "undefined [#{$id}]");
        }
    }

    public function term(): mixed
    {
        return $this->term;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'langRequired',
            ],
        ];
    }
}
