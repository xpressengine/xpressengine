<?php

/**
 * Class FrontendTagServiceProvider
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Providers;

use Illuminate\Support\ServiceProvider;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Html\Tags\BodyClass;
use Xpressengine\Presenter\Html\Tags\CSSFile;
use Xpressengine\Presenter\Html\Tags\Html;
use Xpressengine\Presenter\Html\Tags\IconFile;
use Xpressengine\Presenter\Html\Tags\JSFile;
use Xpressengine\Presenter\Html\Tags\JSVariable;
use Xpressengine\Presenter\Html\Tags\Meta;
use Xpressengine\Presenter\Html\Tags\Preload;
use Xpressengine\Presenter\Html\Tags\Route;
use Xpressengine\Presenter\Html\Tags\Rule;
use Xpressengine\Presenter\Html\Tags\Title;
use Xpressengine\Presenter\Html\Tags\Translation;

/**
 * Class FrontendTagServiceProvider
 *
 * FrontendHandler에 core frontend tag class를 등록한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FrontendTagServiceProvider extends ServiceProvider
{
    /**
     * FrontendHandler magic method 이름과 실제 tag class의 매핑.
     *
     * @var array<string, class-string>
     */
    private array $frontendTags = [
        'title' => Title::class,
        'meta' => Meta::class,
        'icon' => IconFile::class,
        'css' => CSSFile::class,
        'js' => JSFile::class,
        'bodyClass' => BodyClass::class,
        'html' => Html::class,
        'route' => Route::class,
        'rule' => Rule::class,
        'translation' => Translation::class,
        'preload' => Preload::class,
        'jsVariable' => JSVariable::class,
    ];

    /**
     * FrontendHandler가 컨테이너에서 해석되는 시점에 core tag mapping을 주입한다.
     *
     * binding provider가 만든 원본 Handler와 interception proxy가 적용된 Handler 모두 같은
     * registry를 가져야 하므로 resolving hook에서 등록한다.
     */
    public function register(): void
    {
        $this->app->resolving(
            FrontendHandler::class,
            function (FrontendHandler $frontendHandler): void {
                foreach ($this->frontendTags as $name => $class) {
                    $frontendHandler->addTag($name, $class);
                }
            },
        );
    }
}
