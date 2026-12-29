<?php

/**
 * Class TagBindServiceProvider
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tag\Providers;

use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Tag\Actions\FetchTaggablesAction;
use Xpressengine\Tag\Actions\FetchTagsAction;
use Xpressengine\Tag\Actions\ManageTagAction;
use Xpressengine\Tag\Actions\SyncTaggablesAction;
use Xpressengine\Tag\Decomposers\Contracts\Decomposer;
use Xpressengine\Tag\Decomposers\SimpleDecomposer;
use Xpressengine\Tag\Support\TagWordNormalizer;
use Xpressengine\Tag\TagHandler;

/**
 * Class TagBindServiceProvider
 *
 * Tag 도메인 서비스를 코어 provider에서 직접 바인딩한다.
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TagBindServiceProvider extends ServiceProvider
{
    /**
     * 코어 타입 바인딩을 레거시 컨테이너 별칭으로 다시 노출할 매핑이다.
     *
     * @var array<class-string, string>
     */
    private array $aliasMap = [
        TagHandler::class => 'xe.tag',
    ];

    /**
     * 인터페이스만 구현체로 연결하고, 나머지 stateless 협력 객체는 자동 해석을 사용한다.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        Decomposer::class => SimpleDecomposer::class,
    ];

    /**
     * 레거시 핸들러 진입점과 별칭만 등록한다.
     */
    public function register(): void
    {
        $this->registerTagHandler();
        $this->registerAliases();
    }

    /**
     * 오래된 확장 지점이 기대하는 interception proxy 형태로 `TagHandler`를 감싼다.
     */
    private function registerTagHandler(): void
    {
        $this->app->singleton(
            abstract: TagHandler::class,
            concrete: static function (Application $application): TagHandler {
                /** @var InterceptionHandler $interceptionHandler */
                $interceptionHandler = $application->make(
                    InterceptionHandler::class,
                );

                $proxyClass = $interceptionHandler->proxy(
                    targetClass: TagHandler::class,
                    alias: 'XeTag',
                );

                return new $proxyClass(
                    $application->make(ManageTagAction::class),
                    $application->make(FetchTagsAction::class),
                    $application->make(FetchTaggablesAction::class),
                    $application->make(SyncTaggablesAction::class),
                    $application->make(Decomposer::class),
                    $application->make(TagWordNormalizer::class),
                );
            },
        );
    }

    /**
     * 애플리케이션 표면이 기대하는 `xe.tag` 별칭을 유지한다.
     */
    private function registerAliases(): void
    {
        foreach ($this->aliasMap as $class => $alias) {
            $this->app->alias($class, $alias);
        }
    }
}
