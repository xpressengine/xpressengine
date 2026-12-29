<?php

/**
 * Class ThemeSettingsActionService
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Services;

use Xpressengine\Theme\Actions\ThemeSettingsAction;
use Xpressengine\Theme\Exceptions\ThemeNotSupportedException;

/**
 * Class ThemeSettingsActionService
 *
 * Theme 설정 액션을 서비스 계층으로 노출해 Controller와 Action 결합을 분리한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ThemeSettingsActionService
{
    /**
     * Theme 설정 변경 유스케이스를 서비스 경계로 감싼다.
     */
    public function __construct(
        private ThemeSettingsAction $themeSettingsAction,
    ) {
    }

    /**
     * 설정 가능한 Theme에 새 config instance를 생성한다.
     *
     * @throws ThemeNotSupportedException
     */
    public function create(string $themeComponentId, string $title): string
    {
        return $this->themeSettingsAction->create($themeComponentId, $title);
    }

    /**
     * 공개 theme instance id와 요청 payload를 기준으로 Theme config를 갱신한다.
     *
     * @param array<string, mixed> $data
     *
     * @throws ThemeNotSupportedException
     */
    public function update(string $themeInstanceId, array $data): void
    {
        $this->themeSettingsAction->update($themeInstanceId, $data);
    }

    /**
     * 공개 theme instance id 기준으로 Theme config 삭제와 연결 파일 정리 흐름을 수행한다.
     *
     * @throws ThemeNotSupportedException
     */
    public function delete(string $themeInstanceId): void
    {
        $this->themeSettingsAction->delete($themeInstanceId);
    }
}
