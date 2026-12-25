<?php

/**
 * Class FormLangText
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\UIObjects\Form;

use App\UIObjects\Lang\LangText;
use Exception;
use Illuminate\Support\Arr;

/**
 * Class FormLangText
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FormLangText extends FormText
{
    /**
     * The component id.
     */
    protected static string $id = 'uiobject/xpressengine@formLangText';

    /**
     * 언어 입력 UIObject를 감싸는 langText UIObject로 치환한다.
     *
     * @throws Exception
     */
    protected function createInput(): string
    {
        $arguments = $this->arguments;

        $value = Arr::get($arguments, key: 'value');

        if ($value !== null) {
            Arr::set(array: $arguments, key: 'langKey', value: $value);
        }

        return (string) uio(LangText::getId(), $arguments);
    }
}
