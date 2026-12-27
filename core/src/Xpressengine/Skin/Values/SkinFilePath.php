<?php

/**
 * Class SkinFilePath
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Values;

use InvalidArgumentException;
use Stringable;

/**
 * Class SkinFilePath
 *
 * file 기반 skin render 대상 경로를 안전한 템플릿 파일 경로로 고정한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SkinFilePath implements Stringable
{
    private function __construct(
        private string $value,
    ) {
    }

    /**
     * 문자열 캐스팅 시 내부 파일 경로 값을 그대로 노출한다.
     */
    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * 렌더링 가능한 안전한 PHP 템플릿 파일 경로를 생성한다.
     *
     * [검증 순서]
     * - 빈 문자열, null byte, stream wrapper 경로를 먼저 차단한다.
     * - 경로 구분자를 정규화한 뒤 상위 경로 이동(`..`) 여부를 검사한다.
     * - 최종적으로 `.php` 확장자만 허용한다.
     *
     * @throws InvalidArgumentException 허용되지 않는 파일 경로 형식이 전달된 경우
     */
    public static function fromString(string $file): self
    {
        $path = trim($file);
        self::assertDefined($path);
        self::assertNoNullBytes($file);
        self::assertNoStreamWrapper($path);

        $normalized = self::normalizeSeparators(
            $path,
        );

        self::assertRelativePath($normalized);
        self::assertNoParentTraversal($normalized);
        self::assertPhpFile($normalized);

        return new self($path);
    }

    /**
     * 검증이 완료된 원본 파일 경로 문자열을 반환한다.
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * 공백만 포함된 경로를 차단한다.
     */
    private static function assertDefined(string $path): void
    {
        if ($path !== '') {
            return;
        }

        throw new InvalidArgumentException(
            'Skin file path is not defined.',
        );
    }

    /**
     * null byte 기반 문자열 종료 우회 패턴을 차단한다.
     */
    private static function assertNoNullBytes(string $path): void
    {
        if (! str_contains($path, "\0")) {
            return;
        }

        throw new InvalidArgumentException(
            'Skin file path contains null bytes.',
        );
    }

    /**
     * `php://`, `file://` 같은 stream wrapper 접근을 차단한다.
     */
    private static function assertNoStreamWrapper(string $path): void
    {
        if (! str_contains($path, '://')) {
            return;
        }

        throw new InvalidArgumentException(
            'Skin file path cannot use stream wrappers.',
        );
    }

    /**
     * 경로 traversal 검사를 위해 구분자를 슬래시(`/`)로 통일한다.
     */
    private static function normalizeSeparators(string $path): string
    {
        return str_replace('\\', '/', $path);
    }

    /**
     * 절대 경로를 차단해 file render 대상을 skin이 제공한 상대 템플릿 경로로 제한한다.
     */
    private static function assertRelativePath(string $path): void
    {
        if (! str_starts_with($path, '/') && preg_match('/^[A-Za-z]:/', $path) !== 1) {
            return;
        }

        throw new InvalidArgumentException(
            'Skin file path must be relative.',
        );
    }

    /**
     * 상위 경로 이동을 유도하는 `..` segment를 차단한다.
     */
    private static function assertNoParentTraversal(string $path): void
    {
        if (! self::containsParentTraversal($path)) {
            return;
        }

        throw new InvalidArgumentException(
            'Skin file path cannot contain parent traversal segments.',
        );
    }

    /**
     * 렌더링 대상을 PHP 템플릿 파일 확장자로 제한한다.
     */
    private static function assertPhpFile(string $path): void
    {
        if (str_ends_with(strtolower($path), '.php')) {
            return;
        }

        throw new InvalidArgumentException(
            'Skin file path must point to a PHP view file.',
        );
    }

    /**
     * `..` path segment를 포함하는 상위 디렉터리 traversal 시도를 감지한다.
     */
    private static function containsParentTraversal(string $path): bool
    {
        return in_array('..', explode('/', $path), true);
    }
}
