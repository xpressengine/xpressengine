<?php

/**
 * Class BlankTheme
 *
 * @category    Themes
 * @package     Xpressengine\Theme\Components\Themes
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Components\Themes;

use Illuminate\View\View;
use Xpressengine\Theme\Constructs\AbstractTheme;

/**
 * Class BlankTheme
 *
 * @category    Themes
 * @package     App\Themes
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class BlankTheme extends AbstractTheme
{
    private const string TITLE_TRANSLATION_KEY = 'xe::theme';

    private const string DISUSE_TRANSLATION_KEY = 'xe::disuse';

    private const string DESCRIPTION = '테마를 출력하지 않습니다.';

    private const string SCREENSHOT_PATH = 'assets/core/common/img/default_image_196x140.jpg';

    public static string $id = 'theme/xpressengine@blankTheme';

    protected static $supportDesktop = true;

    protected static $supportMobile = true;

    public static function hasSetting(): bool
    {
        return false;
    }

    public static function getTitle(): string
    {
        $themeTitle = xe_trans(self::TITLE_TRANSLATION_KEY);
        $disuseTitle = xe_trans(self::DISUSE_TRANSLATION_KEY);

        return sprintf('%s %s', $themeTitle, $disuseTitle);
    }

    public static function getDescription(): string
    {
        return self::DESCRIPTION;
    }

    public static function getScreenshot(): string
    {
        return self::SCREENSHOT_PATH;
    }

    public static function boot(): void
    {
    }

    public static function getSettingsURI(): string
    {
        return '';
    }

    public function render(): View
    {
        /** @var View $view */
        $view = view('themes.blank');

        return $view;
    }
}
