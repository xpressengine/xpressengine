<?php

/**
 * Class PresenterInterceptServiceProvider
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

use App\Facades\XeSite;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Media\Models\Image;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;

/**
 * Class PresenterInterceptServiceProvider
 *
 * Presenter 렌더링 직전에 기본 frontend asset을 적재한다.
 *
 * - console/ajax 요청에서는 asset side effect를 만들지 않는다.
 * - 현재 repo에 존재가 확인된 기본 CSS/JS만 적재해 legacy market 자산 의존성을 피한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PresenterInterceptServiceProvider extends ServiceProvider
{
    /**
     * 기본으로 load할 frontend CSS 자원 목록.
     *
     * @var array<string>
     */
    private const array DEFAULT_CSS_ASSETS = [
        'assets/core/common/css/xe-common.css',
        'assets/core/xe-ui-component/xe-ui-component.css',
        'https://cdn.jsdelivr.net/npm/@xpressengine/xeicon@2.4.0/xeicon.min.css',
    ];

    /**
     * 기본으로 load할 frontend JS 자원 목록.
     *
     * @var array<string>
     */
    private const array DEFAULT_JS_ASSETS = [
        'assets/vendor.js',
        'assets/common.js',
        'assets/core/common/js/xe.bundle.js',
    ];

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            intercept(
                pointCut: 'Presenter@make',
                name: 'frontend.load.default',
                advice: function (
                    $method,
                    $id,
                    array $data = [],
                    array $mergeData = [],
                    $html = true,
                    $api = false,
                ) {
                    if (request()->ajax()) {
                        return $method($id, $data, $mergeData, $html, $api);
                    }

                    /** @var FrontendHandler $frontendHandler */
                    $frontendHandler = app(
                        abstract: FrontendHandler::class,
                    );

                    $this->loadTitle($frontendHandler);
                    $this->loadDefaultFiles($frontendHandler);
                    $this->loadIcon($frontendHandler);

                    return $method($id, $data, $mergeData, $html, $api);
                },
            );
        }
    }

    /**
     * 기본 wrapper view가 출력하는 head slot에 XE runtime asset을 등록한다.
     */
    private function loadDefaultFiles(FrontendHandler $frontendHandler): void
    {
        $frontendHandler->css(self::DEFAULT_CSS_ASSETS)->load();

        $frontendHandler->js(self::DEFAULT_JS_ASSETS)
            ->prependTo(location: 'head')->load();
    }

    /**
     * 페이지가 제목을 지정하지 않았을 때 사이트 제목을 기본값으로 사용한다.
     */
    private function loadTitle(FrontendHandler $frontendHandler): void
    {
        if (blank($frontendHandler->output('title'))) {
            $siteConfig = XeSite::getSiteConfig();

            $frontendHandler->title(
                $siteConfig['site_title'] ?? config('app.name'),
            );
        }
    }

    /**
     * favicon 설정이 실제 media image로 해석될 때만 icon tag를 등록한다.
     */
    private function loadIcon(FrontendHandler $frontendHandler): void
    {
        $siteConfig = XeSite::getSiteConfig();

        $imageId = $siteConfig->get('favicon.id');

        if (! is_int($imageId) && (! is_string($imageId) || $imageId === '')) {
            return;
        }

        $favicon = $this->app->make(FileRepository::class)->query()
            ->where('site_key', XeSite::getCurrentSiteKey())
            ->whereIn('mime', Image::getMimes())
            ->find($imageId);

        if ($favicon instanceof File) {
            $frontendHandler->icon($favicon->url())->load();
        }
    }
}
