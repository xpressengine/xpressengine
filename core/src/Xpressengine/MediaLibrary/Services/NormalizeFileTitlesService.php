<?php

/**
 * Class NormalizeFileTitlesService
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\MediaLibrary\Services;

use Xpressengine\MediaLibrary\Actions\NormalizeFileTitlesAction;

/**
 * Class NormalizeFileTitlesService
 *
 * 미디어 라이브러리 파일 제목 NFC 정규화 작업을 서비스 계층에서 감싼다.
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class NormalizeFileTitlesService
{
    public function __construct(
        private NormalizeFileTitlesAction $normalizeFileTitlesAction,
    ) {
    }

    /**
     * @return array{
     *     scanned: int,
     *     updated: int
     * }
     */
    public function normalize(bool $dryRun = false): array
    {
        return $this->normalizeFileTitlesAction->execute(
            $dryRun,
        );
    }
}
