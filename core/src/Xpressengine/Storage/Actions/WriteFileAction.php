<?php

/**
 * Class WriteFileAction
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Actions;

use Xpressengine\Storage\Factories\TempFileFactory;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Values\PendingStorageFile;
use Xpressengine\Storage\Values\StoragePlacement;
use Xpressengine\Storage\Values\StoredFileContent;
use Xpressengine\User\UserInterface;

/**
 * Class WriteFileAction
 *
 * 문자열 content를 storage 파일로 저장하고 파일 메타데이터를 생성한다.
 *
 * - 저장할 내용, 저장 위치, 파일 귀속 정보를 분리해 저장 흐름을 실행한다.
 * - 저장 disk 결정, 실제 파일 기록, files 테이블 메타데이터 생성을 한 트랜잭션성 흐름으로 묶는다.
 * - 업로드 파일 검증은 StoreUploadedFileAction 책임이므로 담당하지 않는다.
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class WriteFileAction
{
    /**
     * 파일 저장에 필요한 협력자를 주입한다.
     */
    public function __construct(
        private PersistFileAction $persistFileAction,
        private TempFileFactory $tempFileFactory,
    ) {
    }

    /**
     * 문자열 content를 저장소에 기록하고 대응하는 storage 파일 엔티티를 반환한다.
     *
     * @param StoredFileContent $storedFileContent 저장할 문자열 content와 저장 파일명을 담은 값
     * @param StoragePlacement $storagePlacement 저장 disk, base path, filesystem option, distributor 정책
     * @param UserInterface $user 파일 소유자로 기록할 사용자.
     * @param string|null $originFileId 원본 파일 연결이 필요한 경우 참조할 기존 File ID
     */
    public function create(
        StoredFileContent $storedFileContent,
        StoragePlacement $storagePlacement,
        UserInterface $user,
        ?string $originFileId = null,
    ): File {
        // Distributor와 파일 메타데이터 산출은 BaseFile 계약을 사용하므로,
        // 문자열 content를 임시 파일로 materialize한다.
        $contentFile = $this->tempFileFactory->create(
            $storedFileContent->content,
        );

        try {
            // 저장 실행을 위한 pending 파일 메타데이터를 구성한다.
            $pendingFile = PendingStorageFile::make(
                content: $storedFileContent->content,
                filename: $storedFileContent->filename,
                clientName: $storedFileContent->filename,
                mime: (string) $contentFile->getMimeType(),
                size: (int) $contentFile->getSize(),
                originFileId: $originFileId,
            );

            return $this->persistFileAction->persist(
                $pendingFile,
                $storagePlacement,
                $contentFile,
                $user,
            );
        } finally {
            $contentFile->destroy();
        }
    }
}
