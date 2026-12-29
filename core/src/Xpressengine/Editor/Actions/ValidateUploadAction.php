<?php

/**
 * Class ValidateUploadAction
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Actions;

use Illuminate\Http\UploadedFile;
use Xpressengine\Editor\Constructs\AbstractEditor;

/**
 * Class ValidateUploadAction
 *
 * Editor 인스턴스 설정을 기준으로 업로드 가능 여부를 판정한다.
 *
 * - 파일 크기와 확장자 제약을 Editor 도메인 경계에서 해석한다.
 * - 업로드 가능 여부만 판정하고 Validator/HTTP 예외 변환은 호출자에게 맡긴다.
 * - 컨트롤러, Rule 등 여러 진입점이 같은 정책을 재사용할 수 있게 한다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ValidateUploadAction
{
    /**
     * 업로드 파일이 Editor 설정을 위반하면 메시지 키와 치환값을 반환한다.
     *
     * @return array{
     *     messageKey: string,
     *     parameters: array<string, mixed>
     * }|null
     */
    public function validate(AbstractEditor $editor, UploadedFile $uploadedFile): ?array
    {
        $fileSizeFailure = $this->validateFileMaxSize(
            $editor,
            $uploadedFile,
        );

        if ($fileSizeFailure !== null) {
            return $fileSizeFailure;
        }

        return $this->validateFileExtension(
            $editor,
            $uploadedFile,
        );
    }

    /**
     * 업로드 파일 크기가 Editor 설정 최대치를 넘으면 실패 정보를 반환한다.
     *
     * @return array{
     *     messageKey: string,
     *     parameters: array<string, mixed>
     * }|null
     */
    public function validateFileMaxSize(AbstractEditor $editor, UploadedFile $uploadedFile): ?array
    {
        if (! $editor->isOverUploadedFileMaxSize($uploadedFile->getSize())) {
            return null;
        }

        return [
            'messageKey' => 'xe::msgMaxFileSize',
            'parameters' => [
                'fileMaxSize' => $editor->uploadedFileMaxSize(),
                'uploadFileName' => e($uploadedFile->getClientOriginalName()),
            ],
        ];
    }

    /**
     * 업로드 파일 확장자가 Editor 허용 목록을 벗어나면 실패 정보를 반환한다.
     *
     * @return array{
     *     messageKey: string,
     *     parameters: array<string, mixed>
     * }|null
     */
    public function validateFileExtension(AbstractEditor $editor, UploadedFile $uploadedFile): ?array
    {
        $uploadedExtension = $uploadedFile->getClientOriginalExtension();

        if ($editor->isAllowedFileExtension($uploadedExtension)) {
            return null;
        }

        return [
            'messageKey' => 'xe::msgAvailableUploadingFiles',
            'parameters' => [
                'extensions' => implode(', ', $editor->extensions()),
                'uploadFileName' => e($uploadedFile->getClientOriginalName()),
            ],
        ];
    }
}
