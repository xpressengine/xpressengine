<?php

/**
 * Class FilesystemConfigStore
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Stores;

use Illuminate\Contracts\Config\Repository as ConfigRepository;

/**
 * Storage가 사용하는 filesystems 설정 접근을 한 경계로 모은다.
 *
 * - MIME filter, disk URL, 분산 저장 설정처럼 런타임 filesystems 설정을 읽는다.
 * - 설정 값을 사용하는 객체가 Laravel config key 구조를 직접 알지 않도록 캡슐화한다.
 * - 설정 변경이나 저장은 담당하지 않는다.
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final readonly class FilesystemConfigStore
{
    /**
     * Laravel config repository를 통해 filesystems 설정을 읽는다.
     */
    public function __construct(
        private ConfigRepository $configRepository,
    ) {
    }

    /**
     * 전체 filesystems 설정을 배열로 반환한다.
     *
     * @return array<string, mixed>
     */
    public function filesystems(): array
    {
        $filesystems = $this->configRepository->get('filesystems', []);

        return is_array($filesystems) ? $filesystems : [];
    }

    /**
     * 기본 storage disk 이름을 반환한다.
     */
    public function defaultDisk(): string
    {
        $defaultDisk = $this->filesystems()['default'] ?? '';

        return is_string($defaultDisk) ? $defaultDisk : '';
    }

    /**
     * 등록된 disk 설정 목록을 반환한다.
     *
     * @return array<string, array<string, mixed>>
     */
    public function disks(): array
    {
        $disks = $this->filesystems()['disks'] ?? [];

        return is_array($disks) ? $disks : [];
    }

    /**
     * 지정한 disk 설정을 반환한다.
     *
     * @return array<string, mixed>
     */
    public function disk(string $name): array
    {
        return $this->disks()[$name] ?? [];
    }

    /**
     * 지정한 MIME filter map을 반환한다.
     *
     * @return array<string, mixed>
     */
    public function mimeMap(string $type): array
    {
        $map = $this->filesystems()['mimes'][$type] ?? [];

        return is_array($map) ? $map : [];
    }

    /**
     * 기본 MIME filter 유형을 반환한다.
     */
    public function defaultMimeFilter(): string
    {
        $filter = $this->filesystems()['filter'] ?? 'none';

        return is_string($filter) ? $filter : 'none';
    }

    /**
     * 분산 저장 설정이 켜져 있는지 확인한다.
     */
    public function isDivisionEnabled(): bool
    {
        return ($this->filesystems()['division']['enable'] ?? false) === true;
    }

    /**
     * 분산 저장에 사용할 disk 목록을 반환한다.
     *
     * @return list<string>
     */
    public function divisionDisks(): array
    {
        $disks = $this->filesystems()['division']['disks'] ?? [];

        if (! is_array($disks)) {
            return [];
        }

        return array_values(array_filter($disks, 'is_string'));
    }
}
