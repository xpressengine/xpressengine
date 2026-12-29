<?php

/**
 * Class StoredFileContent
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Values;

use Xpressengine\Storage\Support\StorageFilename;

/**
 * Class StoredFileContent
 *
 * 문자열 content 저장에 필요한 내용과 안전한 저장 파일명을 함께 전달한다.
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class StoredFileContent
{
    public string $filename;

    /**
     * make()에서 전달한 content와 안전한 저장 파일명을 보관한다.
     */
    private function __construct(
        string $filename,
        public string $content,
    ) {
        $this->filename = StorageFilename::ensureSafe($filename);
    }

    /**
     * 파일명 우선 순서의 value object를 생성한다.
     */
    public static function make(string $filename, string $content): self
    {
        return new self($filename, $content);
    }
}
