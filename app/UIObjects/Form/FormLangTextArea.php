<?php

/**
 * Class FormLangTextArea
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

use Exception;
use Illuminate\Support\Arr;
use Spatie\Html\Elements\Element;

/**
 * Class FormLangTextArea
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FormLangTextArea extends FormTextArea
{
    /**
     * The component id
     *
     * @var string
     */
    protected static string $id = 'uiobject/xpressengine@formLangTextArea';

    /**
     * langTextArea 위젯을 렌더링한다.
     *
     * @throws Exception
     */
    protected function createTextarea(): Element
    {
        $arguments = $this->arguments;
        $value = Arr::get($arguments, key: 'value');

        $textarea = $this->htmlElement('div');

        if ($value !== null) {
            Arr::set($arguments, 'langKey', $value);
        }

        return $this->setElementContent(
            element: $textarea,
            content: (string) uio('langTextArea', $arguments),
        );
    }
}
