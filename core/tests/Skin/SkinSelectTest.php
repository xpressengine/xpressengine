<?php

/**
 * Class SkinSelectTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Skin;

use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use Xpressengine\Skin\Components\UIObjects\SkinSelectUIObject as CoreSkinSelect;
use Xpressengine\Skin\SkinEntityFactory;
use Xpressengine\Skin\SkinFactory;
use Xpressengine\Skin\SkinHandler;

/**
 * Class SkinSelectTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinSelectTest extends TestCase
{
    public function test_render_outputs_skin_options(): void
    {
        $select = new CoreSkinSelect(
            $this->makeSkinHandler(),
            new SkinEntityFactory(new SkinFactory(new Container())),
            [
                'target' => 'board',
                'name' => 'skin.select',
            ],
        );

        $html = $select->render();

        $this->assertStringContainsString('name="skin[select]"', $html);
        $this->assertStringContainsString(
            '<option value="desktop">Desktop Skin</option>',
            $html,
        );
        $this->assertStringContainsString(
            '<option value="mobile">Mobile Skin</option>',
            $html,
        );
    }

    public function test_render_prefers_selected_over_value(): void
    {
        $select = new CoreSkinSelect(
            $this->makeSkinHandler(),
            new SkinEntityFactory(new SkinFactory(new Container())),
            [
                'target' => 'board',
                'selected' => [
                    'mobile',
                ],
                'value' => [
                    'desktop',
                ],
            ],
        );

        $html = $select->render();

        $this->assertStringContainsString(
            '<option value="mobile" selected="selected">Mobile Skin</option>',
            $html,
        );
        $this->assertStringNotContainsString(
            '<option value="desktop" selected="selected">Desktop Skin</option>',
            $html,
        );
    }

    private function makeSkinHandler(): SkinHandler
    {
        $skinHandler = $this->createStub(SkinHandler::class);

        $skinHandler
            ->method('getClassList')
            ->willReturn([
                'desktop' => DesktopFakeSkin::class,
                'mobile' => MobileFakeSkin::class,
            ]);

        return $skinHandler;
    }
}

/**
 * Class DesktopFakeSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DesktopFakeSkin extends \Xpressengine\Skin\Constructs\AbstractSkin
{
    protected static $id = 'desktop';

    public static function getTitle(): string
    {
        return 'Desktop Skin';
    }
}

/**
 * Class MobileFakeSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MobileFakeSkin extends \Xpressengine\Skin\Constructs\AbstractSkin
{
    protected static $id = 'mobile';

    public static function getTitle(): string
    {
        return 'Mobile Skin';
    }
}
