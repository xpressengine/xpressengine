<?php

/**
 * Class WidgetComponentNamespaceTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Widget;

use PHPUnit\Framework\TestCase;
use Xpressengine\Skin\Constructs\GenericSkin;
use Xpressengine\Widget\Components\Widgets\BoardTrend;
use Xpressengine\Widget\Components\Widgets\ContentInfo;
use Xpressengine\Widget\Components\Widgets\DownloadRank;
use Xpressengine\Widget\Components\Widgets\HtmlWidget;
use Xpressengine\Widget\Components\Widgets\MenuPrint;
use Xpressengine\Widget\Components\Widgets\StorageSpace;
use Xpressengine\Widget\Components\Widgets\SystemInfo;
use Xpressengine\Widget\Components\Widgets\UserInfo;
use Xpressengine\Widget\Components\Widgets\WelcomeMessage;
use Xpressengine\Widget\Components\WidgetSkins\BoardTrendSkin;
use Xpressengine\Widget\Components\WidgetSkins\ContentInfoSkin;
use Xpressengine\Widget\Components\WidgetSkins\DownloadRankSkin;
use Xpressengine\Widget\Components\WidgetSkins\HtmlWidgetSkin;
use Xpressengine\Widget\Components\WidgetSkins\MenuPrintSkin;
use Xpressengine\Widget\Components\WidgetSkins\StorageSpaceSkin;
use Xpressengine\Widget\Components\WidgetSkins\SystemInfoSkin;
use Xpressengine\Widget\Components\WidgetSkins\UserInfoSkin;
use Xpressengine\Widget\Components\WidgetSkins\WelcomeMessageSkin;
use Xpressengine\Widget\Constructs\AbstractWidget;

/**
 * Class WidgetComponentNamespaceTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetComponentNamespaceTest extends TestCase
{
    public function test_core_widget_components_keep_existing_component_ids(): void
    {
        self::assertSame('widget/xpressengine@contentInfo', ContentInfo::getId());
        self::assertSame('widget/xpressengine@downloadRank', DownloadRank::getId());
        self::assertSame('widget/xpressengine@html', HtmlWidget::getId());
        self::assertSame('widget/xpressengine@menuPrint', MenuPrint::getId());
        self::assertSame('widget/xpressengine@storageSpace', StorageSpace::getId());
        self::assertSame('widget/xpressengine@systemInfo', SystemInfo::getId());
        self::assertSame('widget/xpressengine@userInfo', UserInfo::getId());
        self::assertSame('widget/xpressengine@welcomeMessage', WelcomeMessage::getId());
        self::assertSame('widget/xpressengine@boardTrend', BoardTrend::getId());

        self::assertSame('콘텐츠 현황 위젯', ContentInfo::getTitle());
        self::assertSame('다운로드 위젯', DownloadRank::getTitle());
        self::assertSame('HTML 직접 입력', HtmlWidget::getTitle());
        self::assertSame('Menu print', MenuPrint::getTitle());
        self::assertSame('스토리지 위젯', StorageSpace::getTitle());
        self::assertSame('시스템 정보 위젯', SystemInfo::getTitle());
        self::assertSame('최근 가입 유저 위젯', UserInfo::getTitle());
        self::assertSame('환영 위젯', WelcomeMessage::getTitle());
        self::assertSame('게시글 트렌드 위젯', BoardTrend::getTitle());

        self::assertTrue(is_subclass_of(ContentInfo::class, AbstractWidget::class));
        self::assertTrue(is_subclass_of(DownloadRank::class, AbstractWidget::class));
        self::assertTrue(is_subclass_of(HtmlWidget::class, AbstractWidget::class));
        self::assertTrue(is_subclass_of(MenuPrint::class, AbstractWidget::class));
        self::assertTrue(is_subclass_of(StorageSpace::class, AbstractWidget::class));
        self::assertTrue(is_subclass_of(SystemInfo::class, AbstractWidget::class));
        self::assertTrue(is_subclass_of(UserInfo::class, AbstractWidget::class));
        self::assertTrue(is_subclass_of(WelcomeMessage::class, AbstractWidget::class));
        self::assertTrue(is_subclass_of(BoardTrend::class, AbstractWidget::class));
    }

    public function test_core_widget_skins_keep_component_ids(): void
    {
        self::assertSame(
            'widget/xpressengine@contentInfo/skin/xpressengine@default',
            ContentInfoSkin::getId(),
        );
        self::assertSame(
            'widget/xpressengine@downloadRank/skin/xpressengine@default',
            DownloadRankSkin::getId(),
        );
        self::assertSame(
            'widget/xpressengine@html/skin/xpressengine@default',
            HtmlWidgetSkin::getId(),
        );
        self::assertSame(
            'widget/xpressengine@menuPrint/skin/xpressengine@default',
            MenuPrintSkin::getId(),
        );
        self::assertSame(
            'widget/xpressengine@storageSpace/skin/xpressengine@default',
            StorageSpaceSkin::getId(),
        );
        self::assertSame(
            'widget/xpressengine@systemInfo/skin/xpressengine@default',
            SystemInfoSkin::getId(),
        );
        self::assertSame(
            'widget/xpressengine@userInfo/skin/xpressengine@default',
            UserInfoSkin::getId(),
        );
        self::assertSame(
            'widget/xpressengine@welcomeMessage/skin/xpressengine@default',
            WelcomeMessageSkin::getId(),
        );
        self::assertSame(
            'widget/xpressengine@boardTrend/skin/xpressengine@default',
            BoardTrendSkin::getId(),
        );

        self::assertSame('기본 콘텐츠 현황 위젯 스킨', ContentInfoSkin::getTitle());
        self::assertSame('기본 다운로드 위젯 스킨', DownloadRankSkin::getTitle());
        self::assertSame('기본 HTML 직접 입력 위젯 스킨', HtmlWidgetSkin::getTitle());
        self::assertSame('Menu print default skin', MenuPrintSkin::getTitle());
        self::assertSame('기본 스토리지 위젯 스킨', StorageSpaceSkin::getTitle());
        self::assertSame('기본 시스템 정보 위젯 스킨', SystemInfoSkin::getTitle());
        self::assertSame('기본 최근 가입 유저 위젯 스킨', UserInfoSkin::getTitle());
        self::assertSame('기본 환영 위젯 스킨', WelcomeMessageSkin::getTitle());
        self::assertSame('게시글 트렌드 기본 스킨', BoardTrendSkin::getTitle());

        self::assertTrue(is_subclass_of(ContentInfoSkin::class, GenericSkin::class));
        self::assertTrue(is_subclass_of(DownloadRankSkin::class, GenericSkin::class));
        self::assertTrue(is_subclass_of(HtmlWidgetSkin::class, GenericSkin::class));
        self::assertTrue(is_subclass_of(MenuPrintSkin::class, GenericSkin::class));
        self::assertTrue(is_subclass_of(StorageSpaceSkin::class, GenericSkin::class));
        self::assertTrue(is_subclass_of(SystemInfoSkin::class, GenericSkin::class));
        self::assertTrue(is_subclass_of(UserInfoSkin::class, GenericSkin::class));
        self::assertTrue(is_subclass_of(WelcomeMessageSkin::class, GenericSkin::class));
        self::assertTrue(is_subclass_of(BoardTrendSkin::class, GenericSkin::class));
    }
}
