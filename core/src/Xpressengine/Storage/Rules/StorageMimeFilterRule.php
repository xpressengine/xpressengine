<?php

/**
 * Class StorageMimeFilterRule
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Rules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Storage\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Symfony\Component\HttpFoundation\File\File as BaseFile;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Xpressengine\Storage\Consts\StorageMimeFilterType;
use Xpressengine\Storage\Exceptions\InvalidFileException;
use Xpressengine\Storage\Support\MimeFilter;

/**
 * Class StorageMimeFilterRule
 *
 * 사이트 설정의 MIME filter 정책을 지정된 방식으로 적용하는 업로드 검증 rule이다.
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Rules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class StorageMimeFilterRule implements ValidationRule
{
    public function __construct(
        private MimeFilter $mimeFilter,
        private string $mimeFilterType,
    ) {
    }

    /**
     * allowlist MIME filter 정책으로 업로드 파일을 검증하는 rule을 만든다.
     */
    public static function white(): self
    {
        return self::make(
            StorageMimeFilterType::ALLOWLIST,
        );
    }

    /**
     * listed-check MIME filter 정책으로 업로드 파일을 검증하는 rule을 만든다.
     */
    public static function black(): self
    {
        return self::make(
            StorageMimeFilterType::LISTED_CHECK,
        );
    }

    /**
     * BaseFile 인스턴스인지 확인한 뒤 지정된 MIME filter 정책으로 검증한다.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof BaseFile) {
            $fail('The '.$attribute.' must be a valid file.');

            return;
        }

        // MIME filter 정책을 통과한 파일은 validator 실패를 만들지 않는다.
        if ($this->mimeFilter->isValid($value, $this->mimeFilterType)) {
            return;
        }

        $fail((new InvalidFileException([
            'name' => $this->makeSafeFilename($value),
            'detail' => 'The extension seems to be wrong.',
        ]))->getMessage());
    }

    /**
     * 컨테이너의 Storage MIME filter를 사용해 rule 인스턴스를 만든다.
     */
    private static function make(string $mimeFilterType): self
    {
        $mimeFilter = app(
            MimeFilter::class,
        );

        return new self($mimeFilter, $mimeFilterType);
    }

    /**
     * 실패 메시지에 포함할 파일명을 HTML 렌더링에도 안전하게 만든다.
     */
    private function makeSafeFilename(BaseFile $file): string
    {
        $filename = $file instanceof UploadedFile
            ? $file->getClientOriginalName()
            : $file->getFilename();

        return e($filename);
    }
}
