<?php

/**
 * Class XEUIPresenter
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Presenters
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Presenters;

/**
 * Class XEUIPresenter
 *
 * XE UI grid class 규칙으로 WidgetBox layout HTML을 렌더링한다.
 *
 * BootstrapPresenter의 구조는 그대로 재사용하고, class naming 규칙만 XE UI 접두사 체계로 바꾼다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Presenters
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class XEUIPresenter extends BootstrapPresenter
{
    /**
     * WidgetBox 편집 UI에 노출할 presenter 표시명이다.
     */
    public const string NAME = 'XE UI';

    /**
     * Bootstrap column class를 XE UI class 체계로 변환할 때 붙이는 접두사다.
     */
    private const string COLUMN_CLASS_PREFIX = 'xe-';

    /**
     * XE UI row wrapper 기본 class를 반환한다.
     */
    protected function getRowClass(): string
    {
        return 'xe-row';
    }

    /**
     * Bootstrap 형식 column class 앞에 XE UI 접두사를 덧붙여 같은 grid 계산식을 재사용한다.
     */
    protected function getColumnClass(string $type, int $count): string
    {
        return self::COLUMN_CLASS_PREFIX.parent::getColumnClass($type, $count);
    }
}
