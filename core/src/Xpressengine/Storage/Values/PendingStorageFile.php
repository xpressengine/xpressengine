<?php

/**
 * Class PendingStorageFile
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
 * Class PendingStorageFile
 *
 * Storage에 기록하기 직전의 파일 본문과 메타데이터를 묶어 전달한다.
 *
 * - 업로드 파일과 문자열 본문 저장 경로가 공통으로 사용하는 저장 입력 값을 표현한다.
 * - 내부 저장 파일명은 생성 시점에 정규화해 파일 시스템 경계로 안전하게 넘긴다.
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class PendingStorageFile
{
    /**
     * Storage 내부 경로에 안전한 형태로 정규화된 저장 파일명이다.
     */
    public string $filename;

    /**
     * make()에서 전달한 파일 본문과 files 레코드 메타데이터를 보관한다.
     *
     * @param string $content 저장할 파일 본문
     * @param string $filename Storage 내부에 기록할 파일명
     * @param string $clientName 사용자에게 노출할 원본 파일명
     * @param string $mime files.mime에 기록할 MIME 타입
     * @param int $size 파일 크기(byte)
     * @param string|null $originFileId 교체/파생 파일인 경우 원본 파일 ID
     */
    private function __construct(
        public string $content,
        string $filename,
        public string $clientName,
        public string $mime,
        public int $size,
        public ?string $originFileId = null,
    ) {
        $this->filename = StorageFilename::ensureSafe($filename);
    }

    /**
     * 저장 직전 파일 본문과 files 레코드 메타데이터를 값 객체로 묶는다.
     *
     * @param string $content 저장할 파일 본문
     * @param string $filename Storage 내부에 기록할 파일명
     * @param string $clientName 사용자에게 노출할 원본 파일명
     * @param string $mime files.mime에 기록할 MIME 타입
     * @param int $size 파일 크기(byte)
     * @param string|null $originFileId 교체/파생 파일인 경우 원본 파일 ID
     */
    public static function make(
        string $content,
        string $filename,
        string $clientName,
        string $mime,
        int $size,
        ?string $originFileId = null,
    ): self {
        return new self(
            content: $content,
            filename: $filename,
            clientName: $clientName,
            mime: $mime,
            size: $size,
            originFileId: $originFileId,
        );
    }
}
