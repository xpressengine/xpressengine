<?php

/**
 * Class SaveMenuItemRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use App\Facades\XeStorage;
use App\Http\Requests\XeFormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Xpressengine\Storage\Exceptions\InvalidFileException;
use Xpressengine\Storage\Rules\StorageFileUploadRule;

/**
 * Class SaveMenuItemRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SaveMenuItemRequest extends XeFormRequest
{
    public const array ITEM_IMAGE_NAMES = [
        'menuImage',
        'basicImage',
        'hoverImage',
        'selectedImage',
        'mBasicImage',
        'mHoverImage',
        'mSelectedImage',
    ];

    private const string PENDING_ITEM_IMAGES_SESSION_KEY = 'settings.menu.pendingItemImages';

    // 오래된 미사용 파일은 storage:optimize가 정리한다.
    private const int PENDING_ITEM_IMAGES_LIMIT = 50;

    // formImage UIObject의 기본 maxSize(5,000,000 byte)와 맞춘다.
    private const int ITEM_IMAGE_MAX_KILOBYTES = 4_882;

    public function inheritsParentTheme(): bool
    {
        return $this->input('parentTheme', false) !== false;
    }

    public function desktopTheme(): mixed
    {
        return $this->input('theme_desktop');
    }

    public function mobileTheme(): mixed
    {
        return $this->input('theme_mobile');
    }

    public function itemUrl(): mixed
    {
        return $this->validated('itemUrl');
    }

    public function itemTitle(): mixed
    {
        return $this->validated('itemTitle');
    }

    public function itemImageInput(string $name): mixed
    {
        return $this->input($name);
    }

    public function rules(): array
    {
        return [
            'itemUrl' => [
                'required',
            ],
            'itemTitle' => [
                'langRequired',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'itemUrl.required' => xe_trans('xe::menuItemUrlRequired'),
            'itemTitle.lang_required' => xe_trans('xe::menuItemTitleRequired'),
        ];
    }

    /**
     * @return string[]
     */
    public static function pendingItemImageIds(Request $request): array
    {
        $ids = $request->session()->get(
            self::PENDING_ITEM_IMAGES_SESSION_KEY,
            [],
        );

        return is_array($ids) ? array_values(array_map(
            'strval',
            array_filter($ids, 'is_scalar'),
        )) : [];
    }

    public function forgetPendingItemImages(): void
    {
        $submitted = array_filter(
            array_map($this->itemImageInput(...), self::ITEM_IMAGE_NAMES),
            'is_string',
        );
        $this->session()->put(
            self::PENDING_ITEM_IMAGES_SESSION_KEY,
            array_values(array_diff(self::pendingItemImageIds($this), $submitted)),
        );
    }

    protected function prepareForValidation(): void
    {
        $pending = self::pendingItemImageIds($this);
        $errors = [];

        foreach (self::ITEM_IMAGE_NAMES as $name) {
            $upload = $this->file($name);

            if (! $upload) {
                continue;
            }

            $this->files->remove($name);

            $this->originalRequest->files->remove($name);

            $validator = Validator::make(
                [$name => $upload],
                [
                    $name => [
                        'file',
                        'image',
                        'mimes:gif,jpg,jpeg,png',
                        'max:'.self::ITEM_IMAGE_MAX_KILOBYTES,
                        StorageFileUploadRule::make(),
                    ],
                ],
                [],
                [$name => $this->itemImageLabel($name)],
            );

            if ($validator->fails()) {
                $errors[$name] = $validator->errors()->first($name);

                continue;
            }

            try {
                $file = XeStorage::upload($upload, 'public/menu');
            } catch (InvalidFileException $e) {
                $errors[$name] = $e->getMessage();

                continue;
            }

            // 검증 실패 후에도 미리보기가 남도록 old input을 만드는 원본 요청에도 id를 넣는다.
            $id = (string) $file->getKey();
            $pending[] = $id;
            $this->merge([$name => $id]);
            $this->originalRequest->merge([$name => $id]);
        }

        $this->convertedFiles = null;

        $this->session()->put(
            self::PENDING_ITEM_IMAGES_SESSION_KEY,
            array_slice(array_unique($pending), -self::PENDING_ITEM_IMAGES_LIMIT),
        );

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function itemImageLabel(string $name): string
    {
        $state = [
            'basicImage' => 'xe::default',
            'hoverImage' => 'xe::hover',
            'selectedImage' => 'xe::selected',
            'mBasicImage' => 'xe::default',
            'mHoverImage' => 'xe::hover',
            'mSelectedImage' => 'xe::selected',
        ];

        if (! isset($state[$name])) {
            return xe_trans('xe::menuImage');
        }

        return (str_starts_with($name, 'm') ? 'Mobile' : 'PC').' - '.xe_trans($state[$name]);
    }
}
