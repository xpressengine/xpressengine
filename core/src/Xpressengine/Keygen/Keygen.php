<?php

/**
 * Class Keygen
 *
 * @category    Keygen
 * @package     Xpressengine\Keygen
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mainpage
 * ### configure
 * ```
 * return ['version' => 4, 'namespace' => 'xe-core'];
 * ```
 * > `namespace`는 version 3, 5에서만 필요
 *
 * ### install
 * * composer.json
 * ```
 * "require": {
 *      "xpressengine/keygen": "dev-master"
 * }
 * ```
 *
 * ### usage
 * ```
 * $generator = new Xpressengine\Keygen\Keygen(version: 4);
 * $id = $generator->generate();  // 25769c6c-d34d-4bfe-ba98-e0ee856f3e7a
 * ```
 */

declare(strict_types=1);

namespace Xpressengine\Keygen;

use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;
use Xpressengine\Keygen\Exceptions\UnsupportedGenerationModeException;
use Xpressengine\Keygen\Exceptions\UnsupportedVersionException;

/**
 * Class Keygen
 *
 * XE 런타임에서 사용할 UUID 기반 키를 생성한다.
 *
 * @category    Keygen
 * @package     Xpressengine\Keygen
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
readonly class Keygen
{
    /**
     * 기본 UUID 버전이다.
     */
    private const int DEFAULT_VERSION = 4;

    /**
     * 기본 namespace다.
     */
    private const string DEFAULT_NAMESPACE = 'xe';

    /**
     * generate()에서 허용하는 UUID 버전 목록이다.
     *
     * @var list<int>
     */
    private const array SUPPORTED_VERSIONS = [
        1,
        3,
        4,
        5,
        6,
        7,
    ];

    /**
     * generate()에서 허용하는 문자열 모드 목록이다.
     *
     * @var list<string>
     */
    private const array SUPPORTED_MODES = [
        'orderedUuid',
        'ulid',
    ];

    /**
     * 생성 시 사용할 UUID 버전 또는 모드다.
     */
    private int|string $version;

    private string $namespace;

    public function __construct(
        int|string|null $version = null,
        ?string $namespace = null,
    ) {
        $this->version = $version ?? self::DEFAULT_VERSION;
        $this->namespace = $namespace ?? self::DEFAULT_NAMESPACE;
    }

    /**
     * 특정 UUID 버전을 기본값으로 고정한 Keygen 인스턴스를 생성한다.
     */
    public static function makeVersion(int $version): self
    {
        return new self($version);
    }

    /**
     * 특정 문자열 모드를 기본값으로 고정한 Keygen 인스턴스를 생성한다.
     */
    public static function makeMode(string $mode): self
    {
        return new self($mode);
    }

    /**
     * 생성 시 설정된 버전 또는 모드로 UUID 문자열을 생성한다.
     *
     * 지원 버전은 1, 3, 4, 5, 6, 7이다.
     *
     * @throws UnsupportedVersionException 요청한 버전이 지원되지 않을 때 발생한다.
     * @throws UnsupportedGenerationModeException 요청한 생성 모드가 지원되지 않을 때 발생한다.
     */
    public function generate(): string
    {
        $version = $this->version;

        if (is_string($version)) {
            return $this->generateByModeOrFail($version);
        }

        return match ($version) {
            1 => $this->generateUuidVersion1(),
            3 => $this->generateUuidVersion3($this->namespace),
            4 => $this->generateUuidVersion4(),
            5 => $this->generateUuidVersion5($this->namespace),
            6 => $this->generateUuidVersion6(),
            7 => $this->generateUuidVersion7(),
            default => throw new UnsupportedVersionException([
                'version' => $version,
                'supported_versions' => $this->supportedVersionList(),
            ]),
        };
    }

    /**
     * 예외 메시지와 문서에 사용할 지원 버전 목록을 문자열로 반환한다.
     */
    private function supportedVersionList(): string
    {
        return implode(', ', self::SUPPORTED_VERSIONS);
    }

    /**
     * 지원하는 문자열 생성 모드를 반환한다.
     */
    private function supportedModeList(): string
    {
        return implode(', ', self::SUPPORTED_MODES);
    }

    /**
     * 문자열 모드에 따라 ordered UUID 또는 ULID를 생성한다.
     *
     * @throws UnsupportedGenerationModeException
     */
    private function generateByModeOrFail(string $mode): string
    {
        return match (strtolower($mode)) {
            'ordereduuid' => $this->generateOrderedUuid(),
            'ulid' => $this->generateUlid(),
            default => throw new UnsupportedGenerationModeException([
                'mode' => $mode,
                'supported_modes' => $this->supportedModeList(),
            ]),
        };
    }

    /**
     * 시간 기반 UUID v1 문자열을 생성한다.
     */
    private function generateUuidVersion1(): string
    {
        return Uuid::uuid1()->toString();
    }

    /**
     * 네임스페이스 기반 UUID v3 문자열을 생성한다.
     */
    private function generateUuidVersion3(string $namespace): string
    {
        return Uuid::uuid3(Uuid::NAMESPACE_DNS, $namespace)->toString();
    }

    /**
     * 랜덤 UUID v4 문자열을 생성한다.
     */
    private function generateUuidVersion4(): string
    {
        return Uuid::uuid4()->toString();
    }

    /**
     * 네임스페이스 기반 UUID v5 문자열을 생성한다.
     */
    private function generateUuidVersion5(string $namespace): string
    {
        return Uuid::uuid5(Uuid::NAMESPACE_DNS, $namespace)->toString();
    }

    /**
     * 재정렬된 시간 기반 UUID v6 문자열을 생성한다.
     */
    private function generateUuidVersion6(): string
    {
        return Uuid::uuid6()->toString();
    }

    /**
     * Unix Epoch 시간 기반 UUID v7 문자열을 생성한다.
     */
    private function generateUuidVersion7(): string
    {
        return Uuid::uuid7()->toString();
    }

    /**
     * Laravel의 time-ordered UUID 생성 방식과 호환되는 문자열을 반환한다.
     *
     * 정렬 가능한 식별자가 필요할 때 `makeMode('orderedUuid')`로 선택한다.
     */
    private function generateOrderedUuid(): string
    {
        return (string) Str::orderedUuid();
    }

    /**
     * Laravel의 ULID 생성 방식과 호환되는 문자열을 반환한다.
     *
     * UUID와 별도의 식별자 포맷이 필요할 때 `makeMode('ulid')`로 선택한다.
     */
    private function generateUlid(): string
    {
        return (string) Str::ulid();
    }
}
