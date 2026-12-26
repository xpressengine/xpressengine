<?php

/**
 * Class XeFrontend
 *
 * @category    Presenter
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Html\Tags\BodyClass;
use Xpressengine\Presenter\Html\Tags\CSSFile;
use Xpressengine\Presenter\Html\Tags\Html;
use Xpressengine\Presenter\Html\Tags\IconFile;
use Xpressengine\Presenter\Html\Tags\JSFile;
use Xpressengine\Presenter\Html\Tags\JSVariable;
use Xpressengine\Presenter\Html\Tags\Meta;
use Xpressengine\Presenter\Html\Tags\Preload;
use Xpressengine\Presenter\Html\Tags\Rule;
use Xpressengine\Presenter\Html\Tags\Title;
use Xpressengine\Presenter\Html\Tags\Translation;

/**
 * Class XeFrontend
 *
 * Laravel Facade를 통해 `FrontendHandler` 서비스에 접근할 수 있도록 제공하는 클래스입니다.
 *
 * @method static void addTag(string $name, string $tagClass)
 * @method static string|null output(string $name, mixed ...$arguments)
 * @method static Title title($title) browser title을 입력한다.
 * @method static Meta meta() meta tag를 추가한다.
 * @method static IconFile icon($file) browser icon을 추가한다.
 * @method static CSSFile css($files) css 파일을 추가한다.
 * @method static JSFile js($files) js 파일을 추가한다.
 * @method static BodyClass bodyClass($class) body 태그에 class를 추가한다.
 * @method static Html html($alias) custom html tag를 추가한다.
 * @method static Rule rule($ruleName, $rules) validation rule을 추가한다.
 * @method static Translation translation($keys) javascript에서 사용할 다국어를 추가한다.
 * @method static Preload preload() preload resources
 * @method static JSVariable jsVariable(string $key, mixed $value) javascript 전역 변수를 추가한다.
 *
 * @method static \Xpressengine\Presenter\Html\Tags\Route route(string $routeName, array $route)
 *
 * @mixin FrontendHandler
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeFrontend extends Facade
{
    /**
     * 이 Facade가 참조할 서비스 컨테이너 바인딩 키를 반환합니다.
     *
     * Facade는 이 값을 통해 IoC 컨테이너에서 실제 구현체를
     * 해석(resolve)합니다.
     * 반환값은 항상 문자열이어야 하며, 동적으로 변경되지 않습니다.
     *
     * @return string 서비스 컨테이너 바인딩 키
     */
    protected static function getFacadeAccessor(): string
    {
        return FrontendHandler::class;
    }
}
