<?php

/**
 * Class DownloadRank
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

use App\Facades\XeSite;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Xpressengine\Database\Eloquent\Builder;
use Xpressengine\Device\Enums\DeviceMode;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Policies\FilePolicy;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\Widget\Constructs\AbstractWidget;

/**
 * Class DownloadRank
 *
 * 업로드 파일의 다운로드 수를 기준으로 순위 목록을 렌더링하는 기본 위젯이다.
 *
 * @category    Widgets
 * @package     Xpressengine\Widget\Components\Widgets
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DownloadRank extends AbstractWidget
{
    /**
     * 저장된 위젯 마크업과 플러그인 레지스트리가 이 공개 component id로 위젯을 식별한다.
     */
    private const string COMPONENT_ID = 'widget/xpressengine@downloadRank';

    /**
     * 위젯 선택 UI에 표시할 제목이다.
     */
    private const string TITLE = '다운로드 위젯';

    /**
     * 렌더링할 파일 개수를 담는 설정 페이로드 key다.
     */
    private const string LIMIT_KEY = 'limit';

    /**
     * 설정값이 없을 때 보여줄 기본 파일 개수다.
     */
    private const int DEFAULT_LIMIT = 5;

    /**
     * 과도한 파일 목록 조회와 렌더링 부하를 막기 위한 최대 표시 개수다.
     */
    private const int MAX_LIMIT = 100;

    /**
     * ComponentTrait가 레지스트리 호환을 위해 읽는 static component id 값이다.
     */
    protected static string $id = self::COMPONENT_ID;

    /**
     * 위젯 제목을 반환한다.
     */
    public static function getTitle(): string
    {
        return self::TITLE;
    }

    /**
     * 기본 info metadata를 유지하면서 support와 setting의 일부 값만 런타임에 재정의한다.
     */
    public static function info($key = null, $default = null)
    {
        // 다운로드 순위 위젯은 기본 metadata를 유지하고, 지원 디바이스와 setting schema만 재정의한다.
        $resolvedInfo = [
            'support' => [
                DeviceMode::DESKTOP->value => true,
                DeviceMode::MOBILE->value => true,
            ],
            'setting' => [
                self::LIMIT_KEY => [
                    '_type' => 'text',
                    'label' => '목록수',
                    'description' => xe_trans('xe::descDownloadRankLimit'),
                ],
            ],
        ];

        if (blank($key)) {
            return $resolvedInfo;
        }

        return Arr::get($resolvedInfo, $key, $default);
    }

    /**
     * 다운로드 수와 생성일 기준으로 파일 목록을 조회해 기본 스킨으로 렌더링한다.
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function render(): string
    {
        return $this->renderSkin([
            'files' => $this->fetchDownloadRankFiles(),
        ]);
    }

    /**
     * 설정 페이로드에서 목록 제한값을 정수로 변환한다.
     */
    private function resolveLimit(): int
    {
        $limit = (int) ($this->config[self::LIMIT_KEY] ?? self::DEFAULT_LIMIT);

        if ($limit < 1) {
            return self::DEFAULT_LIMIT;
        }

        return min($limit, self::MAX_LIMIT);
    }

    /**
     * 다운로드 수와 생성일 기준으로 표시할 원본 파일 목록을 조회한다.
     */
    private function fetchDownloadRankFiles(): Collection
    {
        $filesystems = app(FilesystemConfigStore::class);
        $policy = app(FilePolicy::class);
        $limit = $this->resolveLimit();
        $files = new Collection;

        foreach ($this->newFileQuery()->whereNull('origin_id')
            ->where('disk', '!=', 'private')
            ->orderByDesc('download_count')
            ->orderByDesc('created_at')
            ->orderBy('id')
            ->lazy(100) as $file) {
            if ($file->isPublicPath($filesystems) && $policy->view(null, $file)->allowed()) {
                $files->push($file);

                if ($files->count() === $limit) {
                    break;
                }
            }
        }

        return $files;
    }

    /**
     * File 모델 조회에 사용할 XE Eloquent builder를 생성한다.
     *
     * @return Builder<File>
     */
    private function newFileQuery(): Builder
    {
        $file = new File;

        return $file->newQuery()->where(
            $file->qualifyColumn('site_key'),
            XeSite::getCurrentSiteKey(),
        );
    }
}
