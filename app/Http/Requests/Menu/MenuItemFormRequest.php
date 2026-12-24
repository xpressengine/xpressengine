<?php

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

class MenuItemFormRequest extends FormRequest
{
    /**
     * 임의 파일의 미리보기를 노출하지 않도록 이 세션에서 임시 업로드한 이미지만 복원한다.
     *
     * @return array<string, string>
     */
    public function oldItemImages(): array
    {
        $pendingFileIds = SaveMenuItemRequest::pendingItemImageIds($this);
        $images = [];

        foreach (SaveMenuItemRequest::ITEM_IMAGE_NAMES as $name) {
            $fileId = $this->old($name);

            if (is_string($fileId) && in_array($fileId, $pendingFileIds, true)) {
                $images[$name] = $fileId;
            }
        }

        return $images;
    }
}
