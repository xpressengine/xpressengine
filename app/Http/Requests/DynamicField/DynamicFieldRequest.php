<?php

/**
 * Class DynamicFieldRequest
 *
 * @category    Http
 * @package     App\Http\Requests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\DynamicField;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\DynamicField\DynamicFieldHandler;

/**
 * Class DynamicFieldRequest
 *
 * @category    Http
 * @package     App\Http\Requests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class DynamicFieldRequest extends FormRequest
{
    public function databaseName(): mixed
    {
        return $this->input('databaseName');
    }

    public function settings(): array
    {
        // 플러그인별 설정과 다국어 입력은 기본 규칙에 없는 필드도 필요하다.
        return $this->validated() + $this->except('databaseName');
    }

    protected function passedValidation(): void
    {
        $dynamicFieldHandler = app(
            DynamicFieldHandler::class,
        );

        $registry = $dynamicFieldHandler->getRegisterHandler();

        $type = $registry->getType(
            $dynamicFieldHandler,
            $this->validated('typeId'),
        );

        $skin = $registry->getSkin(
            $dynamicFieldHandler,
            $this->input('skinId'),
        );

        validator(
            $this->all(),
            array_merge(
                $type->getSettingsRules(),
                $skin->getSettingsRules(),
            ),
        )->validate();
    }
}
