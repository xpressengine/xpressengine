<?php

/**
 * Class EditorSectionServiceProvider
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Providers;

use App\Http\Sections\EditorSection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Class EditorSectionServiceProvider
 *
 * Registers the public editor selection section, without application classes.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorSectionServiceProvider extends ServiceProvider
{
    private const string BLADE_COMPONENT_PREFIX = 'section';

    private array $sections = [
        'editor' => EditorSection::class,
    ];

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            return;
        }

        foreach ($this->sections as $alias => $sectionClass) {
            $this->registerSectionComponent($alias, $sectionClass);
        }
    }

    private function registerSectionComponent(string $alias, string $sectionClass): void
    {
        Blade::component(
            $sectionClass,
            Str::kebab($alias),
            self::BLADE_COMPONENT_PREFIX,
        );
    }
}
