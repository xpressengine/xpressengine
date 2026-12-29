<?php

/**
 * Class StorageSpace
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
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Arr;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Xpressengine\Device\Enums\DeviceMode;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Widget\Constructs\AbstractWidget;

/**
 * Class StorageSpace
 *
 * storage disk별 mime 사용량과 파일 수를 요약해 출력하는 기본 위젯이다.
 *
 * @category    Widgets
 * @package     Xpressengine\Widget\Components\Widgets
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StorageSpace extends AbstractWidget
{
    /**
     * 저장된 위젯 마크업과 플러그인 레지스트리가 이 공개 component id로 위젯을 식별한다.
     */
    private const string COMPONENT_ID = 'widget/xpressengine@storageSpace';

    /**
     * 위젯 선택 UI에 표시할 제목이다.
     */
    private const string TITLE = '스토리지 위젯';

    /**
     * disk별로 보여줄 mime group 개수를 담는 설정 페이로드 key다.
     */
    private const string LIMIT_KEY = 'limit';

    /**
     * 설정값이 없거나 유효하지 않을 때 보여줄 기본 mime group 개수다.
     */
    private const int DEFAULT_LIMIT = 5;

    /**
     * disk별 mime 통계 렌더링이 과도하게 커지지 않도록 제한하는 최대 개수다.
     */
    private const int MAX_LIMIT = 100;

    /**
     * ComponentTrait가 레지스트리 호환을 위해 읽는 static component id 값이다.
     */
    protected static string $id = self::COMPONENT_ID;

    /**
     * storage disk 설정과 파일 통계 repository를 주입받아 위젯 설정/조회 경계를 고정한다.
     *
     * @param array<string, mixed>|null $config
     */
    public function __construct(
        private readonly ConfigRepository $configRepository,
        private readonly FileRepository $fileRepository,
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
     * 기본 info metadata를 유지하면서 support와 setting의 일부 값만 런타임에 재정의한다.
     */
    public static function info($key = null, $default = null)
    {
        // storage disk 통계 위젯은 기본 metadata를 유지하고, 지원 디바이스와 setting schema만 재정의한다.
        $resolvedInfo = [
            'support' => [
                DeviceMode::DESKTOP->value => true,
                DeviceMode::MOBILE->value => true,
            ],
            'setting' => [
                self::LIMIT_KEY => [
                    '_type' => 'text',
                    'label' => '목록수',
                    'description' => xe_trans('xe::descStorageSpaceLimit'),
                ],
            ],
        ];

        if (blank($key)) {
            return $resolvedInfo;
        }

        return Arr::get($resolvedInfo, $key, $default);
    }

    /**
     * storage disk별 mime 사용량 통계를 기본 스킨으로 렌더링한다.
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function render(): string
    {
        $content = $this->renderSkin(
            $this->buildViewData(),
        );

        return (string) $content;
    }

    /**
     * storage blade가 기대하는 render payload를 조립한다.
     *
     * @return array{
     *     list: array<string, array{
     *         bytes: array<string, int|float>,
     *         count: array<string, int|float>,
     *         total: array{bytes: int|float, count: int|float}
     *     }>,
     *     total: array{bytes: int|float, count: int|float},
     *     siteTotalBytes: int|float,
     *     systemDisk: array{
     *         total: int|float,
     *         free: int|float,
     *         used: int|float,
     *         percentage: int|float
     *     }
     * }
     */
    private function buildViewData(): array
    {
        $limit = $this->resolveLimit();

        $disks = $this->configRepository->get(
            key: 'filesystems.disks',
            default: [],
        );

        $storageUsage = $this->resolveStorageUsage(
            $disks,
            $limit,
        );

        $systemPath = base_path();
        $diskTotal = @disk_total_space($systemPath) ?: 0;
        $diskFree = @disk_free_space($systemPath) ?: 0;
        $diskUsed = $diskTotal - $diskFree;

        $siteTotalBytes = 0;

        foreach ($storageUsage['list'] as $diskData) {
            $siteTotalBytes += array_get($diskData, 'total.bytes', 0);
        }

        return [
            'list' => $storageUsage['list'],
            'total' => $storageUsage['total'],
            'siteTotalBytes' => $siteTotalBytes,
            'systemDisk' => [
                'total' => $diskTotal,
                'free' => $diskFree,
                'used' => $diskUsed,
                'percentage' => $diskTotal > 0 ? (($diskUsed / $diskTotal) * 100) : 0,
            ],
        ];
    }

    /**
     * disk 설정 목록을 순회하며 스킨에 전달할 storage 사용량 payload를 만든다.
     *
     * @param array<string, mixed> $disks
     *
     * @return array{
     *     list: array<string, array{
     *         bytes: array<string, int|float>,
     *         count: array<string, int|float>,
     *         total: array{bytes: int|float, count: int|float}
     *     }>,
     *     total: array{bytes: int|float, count: int|float}
     * }
     */
    private function resolveStorageUsage(array $disks, int $limit): array
    {
        $list = [];

        $total = [
            'bytes' => 0,
            'count' => 0,
        ];

        $siteKey = XeSite::getCurrentSiteKey();

        foreach ($disks as $disk => $setting) {
            $scope = static function (QueryBuilder $query) use ($disk, $siteKey): void {
                $query->where('disk', $disk)->where('site_key', $siteKey);
            };

            $bytes = $this->fileRepository->bytesByMime($scope);
            $counts = $this->fileRepository->countByMime($scope);

            arsort($bytes);

            $diskTotal = [
                'bytes' => array_sum($bytes),
                'count' => array_sum($counts),
            ];

            $total['bytes'] += $diskTotal['bytes'];
            $total['count'] += $diskTotal['count'];

            $list[$disk] = [
                'bytes' => [],
                'count' => [],
                'total' => $diskTotal,
            ];

            $bytes = array_slice($bytes, 0, $limit);
            $counts = array_intersect_key($counts, $bytes);

            $list[$disk] = array_merge($list[$disk], [
                'bytes' => $bytes,
                'count' => $counts,
            ]);
        }

        return [
            'list' => $this->filterVisibleDiskUsage($list),
            'total' => $total,
        ];
    }

    /**
     * 표시할 mime 사용량이 없는 disk 항목을 렌더링 payload에서 제외한다.
     *
     * @param  array<string, array{
     *     bytes: array<string, int|float>,
     *     count: array<string, int|float>,
     *     total: array{bytes: int|float, count: int|float}
     * }>  $list
     * @return array<string, array{
     *     bytes: array<string, int|float>,
     *     count: array<string, int|float>,
     *     total: array{bytes: int|float, count: int|float}
     * }>
     */
    private function filterVisibleDiskUsage(array $list): array
    {
        return array_filter($list, static function (array $item): bool {
            return ! empty($item['bytes']);
        });
    }

    /**
     * 설정 페이로드에서 목록 제한값을 정수로 변환하고 유효하지 않으면 기본값을 사용한다.
     */
    private function resolveLimit(): int
    {
        $limit = (int) array_get($this->config, self::LIMIT_KEY);

        if ($limit < 1) {
            return self::DEFAULT_LIMIT;
        }

        return min($limit, self::MAX_LIMIT);
    }
}
