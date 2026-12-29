<?php

/**
 * Class WelcomeMessage
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Components\Widgets
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Components\Widgets;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Xpressengine\Widget\Constructs\AbstractWidget;

/**
 * Class WelcomeMessage
 *
 * 기본 환영 메시지를 출력하는 위젯이다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Components\Widgets
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WelcomeMessage extends AbstractWidget
{
    /**
     * 위젯 component registry 에서 사용하는 공개 식별자다.
     */
    private const string COMPONENT_ID = 'widget/xpressengine@welcomeMessage';

    /**
     * 관리자 UI와 목록에서 노출할 위젯 이름이다.
     */
    private const string TITLE = '환영 위젯';

    /**
     * ComponentTrait가 레지스트리 호환을 위해 읽는 static component id 값이다.
     */
    protected static string $id = self::COMPONENT_ID;

    public static function getTitle(): string
    {
        return self::TITLE;
    }

    /**
     * skin에 전달할 추가 데이터 없이 기본 환영 화면을 렌더링한다.
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function render(): string
    {
        return $this->renderSkin([]);
    }
}
