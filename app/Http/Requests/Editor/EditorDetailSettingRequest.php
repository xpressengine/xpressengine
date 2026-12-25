<?php

/**
 * Class EditorDetailSettingRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Editor;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class EditorDetailSettingRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorDetailSettingRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = $this->fileSizeRules();

        if ($this->route('instanceId') === null) {
            return $rules + [
                'height' => [
                    'required',
                    'numeric',
                ],
                'fontSize' => [
                    'required',
                ],
            ];
        }

        return $rules + [
            'height' => [
                'nullable',
            ],
            'fontSize' => [
                'nullable',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'height' => xe_trans('xe::editorHeight'),
            'fileMaxSize' => xe_trans('xe::maxFileSize'),
        ];
    }

    /**
     * `php.ini` 용량 표기를 MB 단위 숫자로 변환한다.
     */
    public static function iniSizeToMb(false|string $originalSize): float
    {
        $quantity = trim((string) $originalSize);
        $size = (float) $quantity;

        return match (strtoupper(substr($quantity, -1))) {
            'K' => $size / 1_024,
            'M' => $size,
            'G' => $size * 1_024,
            'T' => $size * 1_024 * 1_024,
            default => $size / (1_024 * 1_024),
        };
    }

    /**
     * 에디터 업로드 설정이 PHP ini 한계를 넘지 않도록 검증 규칙을 조립한다.
     *
     * @return array<string, list<string>>
     */
    private function fileSizeRules(): array
    {
        $fileMaxSize = $this->positiveLimit($this->input('fileMaxSize'));
        $attachMaxSize = $this->positiveLimit($this->input('attachMaxSize'));

        // PHP의 무제한 설정은 제외하고, 총 첨부 한도가 PHP 한도를 완화하지 않도록 한다.
        $limits = array_filter(
            [
                self::iniSizeToMb(ini_get('upload_max_filesize')),
                self::iniSizeToMb(ini_get('post_max_size')),
                $attachMaxSize,
            ],
            static fn (?float $limit): bool => $limit > 0,
        );

        return [
            'fileMaxSize' => [
                'nullable',
                'numeric',
                'min:1',
                ...($limits ? ['max:'.min($limits)] : []),
            ],
            'attachMaxSize' => [
                'nullable',
                'numeric',
                'min:'.max(1, $fileMaxSize ?? 1),
            ],
        ];
    }

    /**
     * 인스턴스/전역 설정 저장이 공유하는 에디터 config payload를 조립한다.
     *
     * `uploadActive`는 요청에 값이 없을 때 대체할 기본 상태다.
     * 인스턴스 설정에서는 `null`을 넘겨 "이 인스턴스에서는 별도 설정 없음" 의미를 유지하고,
     * 전역 설정에서는 `false`를 넘겨 명시적인 on/off 값으로 저장한다.
     *
     * @return array<string, mixed>
     */
    public function configPayload(?bool $defaultUploadActive): array
    {
        $height = $this->validated('height');
        $fontSize = $this->validated('fontSize');
        $fontFamily = $this->input('fontFamily');
        $stylesheet = $this->input('stylesheet');

        $fileMaxSize = $this->storedLimit(
            $this->validated('fileMaxSize'),
        );

        $attachMaxSize = $this->storedLimit(
            $this->validated('attachMaxSize'),
        );

        $extensions = $this->input('extensions');

        $uploadActive = $this->has('uploadActive')
            ? $this->boolean('uploadActive')
            : $defaultUploadActive;

        return [
            'height' => $height,
            'fontSize' => $fontSize,
            'fontFamily' => blank($fontFamily) ? null : (string) $fontFamily,
            'stylesheet' => $stylesheet,
            'uploadActive' => $uploadActive,
            'fileMaxSize' => $fileMaxSize,
            'attachMaxSize' => $attachMaxSize,
            'extensions' => blank($extensions) ? null : strtolower((string) $extensions),
        ];
    }

    /**
     * 설정 저장 시 빈 값이나 0 이하 값은 상위 설정을 따르도록 null로 정리한다.
     */
    private function storedLimit(mixed $value): ?string
    {
        $limit = $this->positiveLimit($value);

        return $limit !== null ? (string) $value : null;
    }

    /**
     * 용량 제한으로 사용할 수 있는 0보다 큰 숫자만 반환한다.
     */
    private function positiveLimit(mixed $value): ?float
    {
        if (blank($value) || ! is_numeric($value)) {
            return null;
        }

        $limit = (float) $value;

        return $limit > 0.0 ? $limit : null;
    }
}
