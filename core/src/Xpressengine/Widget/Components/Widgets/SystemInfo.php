<?php

/**
 * Class SystemInfo
 *
 * @category    Widgets
 * @package     Xpressengine\Widget\Components\Widgets
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Components\Widgets;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Http\Request;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Xpressengine\User\Rating;
use Xpressengine\Widget\Constructs\AbstractWidget;

/**
 * Class SystemInfo
 *
 * 서버와 애플리케이션 런타임 정보를 관리자에게 보여주는 기본 위젯이다.
 *
 * @category    Widgets
 * @package     Xpressengine\Widget\Components\Widgets
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SystemInfo extends AbstractWidget
{
    /**
     * 저장된 위젯 마크업과 플러그인 레지스트리가 이 공개 component id로 위젯을 식별한다.
     */
    private const string COMPONENT_ID = 'widget/xpressengine@systemInfo';

    /**
     * 위젯 선택 UI에 표시할 제목이다.
     */
    private const string TITLE = '시스템 정보 위젯';

    /**
     * ComponentTrait가 레지스트리 호환을 위해 읽는 static component id 값이다.
     *
     * @var string
     */
    protected static string $id = self::COMPONENT_ID;

    /**
     * 서버 환경 정보는 운영 경로와 설정 상태를 포함하므로 관리자 등급에만 노출한다.
     *
     * @var array<int, string>
     */
    public static array $ratingWhiteList = [
        Rating::SUPER,
        Rating::MANAGER,
    ];

    /**
     * 서버 요청 정보와 설정 repository를 주입받아 시스템 정보 조회 경계를 고정한다.
     *
     * @param array<string, mixed>|null $config
     */
    public function __construct(
        private readonly Request $request,
        private readonly ConfigRepository $configRepository,
        ?array $config = null,
    ) {
        parent::__construct($config);
    }

    /**
     * 위젯 제목을 반환한다.
     */
    public static function getTitle(): string
    {
        return self::TITLE;
    }

    /**
     * 현재 서버와 애플리케이션 상태 정보를 기본 스킨으로 렌더링한다.
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function render(): string
    {
        $viewData = [
            'serverSoftware' => $this->request->server('SERVER_SOFTWARE'),
            'phpVersion' => phpversion(),
            'debugMode' => $this->configRepository->get('app.debug') ? 'Yes' : 'No',
            'cacheDriver' => $this->configRepository->get('cache.default'),
            'documentRoot' => $this->request->server('DOCUMENT_ROOT'),
            'maintenanceMode' => app()->isDownForMaintenance(),
            'timeZone' => $this->configRepository->get('app.timezone'),
        ];

        return $this->renderSkin([
            'viewData' => $viewData,
        ]);
    }
}
