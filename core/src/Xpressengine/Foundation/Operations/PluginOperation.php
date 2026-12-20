<?php

/**
 * Class PluginOperation
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation\Operations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Foundation\Operations;

/**
 * 플러그인 설치, 업데이트, 삭제 작업 목록과 결과를 보관한다.
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class PluginOperation extends Operation
{
    /**
     * 설치할 플러그인 패키지와 버전을 추가한다.
     *
     * @param string $name plugin name
     * @param string $version version
     */
    public function install(string $name, string $version): self
    {
        $pendingChanges = $this->getArrayField(
            'todo',
        );

        $installPackages = $this->normalizePackageMap(
            $pendingChanges['install'] ?? [],
        );

        $installPackages[$name] = $version;
        $pendingChanges['install'] = $installPackages;

        $this->operationPayload['todo'] = $pendingChanges;

        return $this;
    }

    /**
     * 설치할 플러그인 목록을 반환한다.
     *
     * @return array<string, string>
     */
    public function getInstall(): array
    {
        return $this->normalizePackageMap(
            $this->getArrayField('todo')['install'] ?? [],
        );
    }

    /**
     * 업데이트할 플러그인 패키지와 버전을 추가한다.
     *
     * @param string $name plugin name
     * @param string $version version
     */
    public function update(string $name, string $version): self
    {
        $pendingChanges = $this->getArrayField(
            'todo',
        );

        $updatePackages = $this->normalizePackageMap(
            $pendingChanges['update'] ?? [],
        );

        $updatePackages[$name] = $version;
        $pendingChanges['update'] = $updatePackages;

        $this->operationPayload['todo'] = $pendingChanges;

        return $this;
    }

    /**
     * 업데이트할 플러그인 목록을 반환한다.
     *
     * @return array<string, string>
     */
    public function getUpdate(): array
    {
        return $this->normalizePackageMap(
            $this->getArrayField('todo')['update'] ?? [],
        );
    }

    /**
     * 삭제할 플러그인 패키지를 추가한다.
     *
     * @param string $name plugin name
     */
    public function uninstall(string $name): self
    {
        $uninstallPluginNames = $this->getUninstall();

        $pendingChanges = $this->getArrayField(
            'todo',
        );

        // 같은 플러그인이 삭제 목록에 중복 기록되지 않도록 한 번만 추가한다.
        if (! in_array($name, $uninstallPluginNames, strict: true)) {
            $uninstallPluginNames[] = $name;
        }

        $pendingChanges['uninstall'] = $uninstallPluginNames;
        $this->operationPayload['todo'] = $pendingChanges;

        return $this;
    }

    /**
     * 삭제할 플러그인 목록을 반환한다.
     *
     * @return list<string>
     */
    public function getUninstall(): array
    {
        return $this->normalizeNameList(
            $this->getArrayField('todo')['uninstall'] ?? [],
        );
    }

    /**
     * 작업 대상과 결과 데이터를 초기화한다.
     */
    public function flush(): self
    {
        unset(
            $this->operationPayload['todo'],
            $this->operationPayload['changed'],
            $this->operationPayload['failed'],
        );

        return $this;
    }

    /**
     * 작업 결과의 성공/실패 목록을 저장한다.
     *
     * @param array<int|string, mixed> $changed changed list
     * @param array<int|string, mixed> $failed failed list
     *
     * @noinspection PhpUnused
     */
    public function setResult(array $changed, array $failed): self
    {
        $this->operationPayload['changed'] = $changed;
        $this->operationPayload['failed'] = $failed;

        return $this;
    }

    /**
     * 성공적으로 변경된 플러그인 목록을 반환한다.
     *
     * @return array<int|string, mixed>
     *
     * @noinspection PhpUnused
     */
    public function getChanged(): array
    {
        return $this->normalizeMixedMap(
            $this->operationPayload['changed'] ?? [],
        );
    }

    /**
     * 실패한 플러그인 목록을 반환한다.
     *
     * @return array<int|string, mixed>
     *
     * @noinspection PhpUnused
     */
    public function getFailed(): array
    {
        return $this->normalizeMixedMap(
            $this->operationPayload['failed'] ?? [],
        );
    }

    /**
     * 저장된 설치/업데이트 대상이 문자열 패키지 맵이 아닐 때 빈 목록으로 정규화한다.
     *
     * @return array<string, string>
     */
    private function normalizePackageMap(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_filter(
            $value,
            static fn ($version, $name) => is_string($name) && is_string($version),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * 삭제 대상 목록에서 문자열 패키지 이름만 추려 중복 없는 순차 배열 형태로 맞춘다.
     *
     * @return list<string>
     */
    private function normalizeNameList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $packageNames = [];

        foreach ($value as $name) {
            if (is_string($name) && ! in_array($name, $packageNames, true)) {
                $packageNames[] = $name;
            }
        }

        return $packageNames;
    }

    /**
     * 변경/실패 결과는 원본 구조를 유지해야 하므로 배열 여부만 검증해 반환한다.
     *
     * @return array<int|string, mixed>
     */
    private function normalizeMixedMap(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
