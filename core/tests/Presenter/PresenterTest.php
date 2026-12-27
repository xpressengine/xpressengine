<?php

/**
 * Class PresenterTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Presenter;

use Closure;
use Illuminate\Http\Request;
use Illuminate\View\Factory as ViewFactory;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;
use Xpressengine\Presenter\Exceptions\InvalidPresenterException;
use Xpressengine\Presenter\Exceptions\NotFoundFormatException;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Presenter\Presenter;
use Xpressengine\Routing\InstanceConfig;
use Xpressengine\Settings\SettingsHandler;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Theme\ThemeHandler;

/**
 * Class PresenterTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PresenterTest extends TestCase
{
    protected FakePresenterRequest $request;

    protected ViewFactory $view;

    protected ThemeHandler $theme;

    protected SkinHandler $skin;

    protected SettingsHandler $settings;

    protected InstanceConfig $instanceConfig;

    public function test_getters_expose_constructor_dependencies(): void
    {
        $presenter = $this->createPresenter();

        self::assertSame($this->view, $presenter->getViewFactory());
        self::assertSame($this->request, $presenter->getRequest());
        self::assertSame($this->instanceConfig, $presenter->getInstanceConfig());
        self::assertSame($this->skin, $presenter->getSkinHandler());
        self::assertSame($this->theme, $presenter->getThemeHandler());
        self::assertSame($this->settings, $presenter->getSettingsHandler());
    }

    public function test_register_stores_factory_by_format(): void
    {
        $presenter = $this->createPresenter();
        $presenter->register(
            'html',
            static fn (Presenter $unusedPresenter): Presentable => new FakePresentable('html'),
        );

        $factories = $this->readProperty($presenter, 'presenterFactories');

        self::assertArrayHasKey('html', $factories);
        self::assertInstanceOf(Closure::class, $factories['html']);
    }

    public function test_set_skin_target_id_updates_target_only(): void
    {
        $presenter = $this->createPresenter();
        $presenter->setSkinTargetId('board');

        self::assertSame('board', $presenter->getSkinTargetId());
        self::assertFalse($presenter->getIsSettings());
    }

    public function test_skin_reset_keeps_settings_mode(): void
    {
        $presenter = $this->createPresenter();
        $presenter->setSettingsSkinTargetId('settings.board');

        $presenter->resetSkinTargetId();

        self::assertNull($presenter->getSkinTargetId());
        self::assertTrue($presenter->getIsSettings());
    }

    public function test_settings_skin_target_enables_settings_mode(): void
    {
        $presenter = $this->createPresenter();
        $presenter->setSettingsSkinTargetId('settings.board');

        self::assertSame('settings.board', $presenter->getSkinTargetId());
        self::assertTrue($presenter->getIsSettings());
    }

    public function test_html_render_partial_toggles_render_type(): void
    {
        $presenter = $this->createPresenter();

        $presenter->htmlRenderPartial();

        self::assertSame(Presenter::RENDER_CONTENT, $presenter->getRenderType());

        $presenter->htmlRenderPartial(false);

        self::assertSame(Presenter::RENDER_ALL, $presenter->getRenderType());
    }

    public function test_html_render_popup_toggles_render_type(): void
    {
        $presenter = $this->createPresenter();

        $presenter->htmlRenderPopup();

        self::assertSame(Presenter::RENDER_POPUP, $presenter->getRenderType());

        $presenter->htmlRenderPopup(false);

        self::assertSame(Presenter::RENDER_ALL, $presenter->getRenderType());
    }

    public function test_share_merges_scalar_and_array_values(): void
    {
        $presenter = $this->createPresenter();

        self::assertSame('value', $presenter->share('key', 'value'));

        $presenter->share(['key1' => 'value1']);

        self::assertSame(
            [
                'key' => 'value',
                'key1' => 'value1',
            ],
            $presenter->getShared(),
        );
    }

    public function test_make_selects_presenter_and_sets_view_state(): void
    {
        $presenter = $this->createPresenter();
        $presenter->register(
            'html',
            static fn (Presenter $unusedPresenter): Presentable => new FakePresentable('html'),
        );

        $presenter->register(
            'json',
            static fn (Presenter $unusedPresenter): Presentable => new FakePresentable('json'),
        );

        $this->request->queueFormats('html', 'html', 'html');

        $renderedHtml = $presenter->make(
            'plugins.board.index',
            ['alpha' => 'one'],
            ['beta' => 'two'],
        );

        self::assertSame('html', $renderedHtml->render());
        self::assertSame('plugins.board.index', $presenter->getId());

        self::assertSame(
            [
                'alpha' => 'one',
                'beta' => 'two',
            ],
            $presenter->getData(),
        );

        $renderedJson = $presenter->makeApi([
            'message' => 'saved',
        ]);

        self::assertSame('json', $renderedJson->render());
        self::assertNull($presenter->getId());

        self::assertSame(
            [
                'message' => 'saved',
            ],
            $presenter->getData(),
        );

        $renderedAll = $presenter->makeAll('plugins.board.index');

        self::assertSame('html', $renderedAll->render());
        self::assertSame('plugins.board.index', $presenter->getId());
    }

    public function test_html_only_view_rejects_json_even_when_renderer_is_registered(): void
    {
        $presenter = $this->createPresenter();
        $presenter->register('json', static fn () => new FakePresentable('json'));
        $this->request->queueFormats('json');
        $this->expectException(NotFoundFormatException::class);
        $presenter->make('register.add-info');
    }

    public function test_get_rejects_unknown_request_format(): void
    {
        $presenter = $this->createPresenter();

        $this->request->queueFormats('html');

        $this->expectException(NotFoundFormatException::class);

        $this->invokeProtectedMethod($presenter, 'get');
    }

    public function test_invalid_presenter_raises_domain_exception(): void
    {
        $presenter = $this->createPresenter();
        $presenter->register(
            'html',
            static fn (Presenter $unusedPresenter): object => new InvalidPresenterStub,
        );

        $this->expectException(InvalidPresenterException::class);

        $presenter->getPresenter('html');
    }

    public function test_toggle_widget_parsing(): void
    {
        $presenter = $this->createPresenter();

        self::assertTrue($presenter->isWidgetParsing());

        $presenter->widgetParsing(false);

        self::assertFalse($presenter->isWidgetParsing());
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new FakePresenterRequest;
        $this->view = $this->createStub(ViewFactory::class);
        $this->theme = $this->createStub(ThemeHandler::class);
        $this->skin = $this->createStub(SkinHandler::class);
        $this->settings = $this->createStub(SettingsHandler::class);
        $this->instanceConfig = $this->createStub(InstanceConfig::class);
    }

    private function createPresenter(): Presenter
    {
        return new Presenter(
            $this->view,
            $this->request,
            $this->theme,
            $this->skin,
            $this->settings,
            $this->instanceConfig,
        );
    }

    private function invokeProtectedMethod(
        Presenter $presenter,
        string $methodName,
        array $parameters = [],
    ): mixed {
        $method = new ReflectionMethod($presenter, $methodName);

        return $method->invokeArgs($presenter, $parameters);
    }

    private function readProperty(Presenter $presenter, string $propertyName): mixed
    {
        $property = new ReflectionProperty($presenter, $propertyName);

        return $property->getValue($presenter);
    }
}

/**
 * Class FakePresentable
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FakePresentable implements Presentable
{
    public function __construct(private readonly string $type)
    {
    }

    public static function format(): string
    {
        return 'fake';
    }

    public function render(): string
    {
        return $this->type;
    }
}

/**
 * Class InvalidPresenterStub
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InvalidPresenterStub
{
}

/**
 * Class FakePresenterRequest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FakePresenterRequest extends Request
{
    /**
     * @var list<string>
     */
    private array $queuedFormats = [];

    public function queueFormats(string ...$formats): void
    {
        $this->queuedFormats = $formats;
    }

    public function format($default = 'html')
    {
        if ($this->queuedFormats === []) {
            return $default;
        }

        return array_shift($this->queuedFormats);
    }
}
