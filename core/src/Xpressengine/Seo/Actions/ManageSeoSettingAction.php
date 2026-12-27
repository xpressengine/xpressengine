<?php

/**
 * Class ManageSeoSettingAction
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @noinspection PhpUnused */

declare(strict_types=1);

namespace Xpressengine\Seo\Actions;

use Xpressengine\Media\Models\Image;
use Xpressengine\Seo\SeoSetting;

/**
 * Class ManageSeoSettingAction
 *
 * SEO 설정 조회와 수정을 하나의 액션 경계로 묶는다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ManageSeoSettingAction
{
    /**
     * Application 계층에서 사용할 SEO 설정 조작 진입점을 구성한다.
     */
    public function __construct(
        private SeoSetting $seoSetting,
    ) {
    }

    /**
     * SEO 설정을 조회합니다.
     *
     * @param string $name 설정 키
     * @param mixed|null $default 기본값
     *
     * @return mixed 설정 값
     */
    public function retrieve(string $name, mixed $default = null): mixed
    {
        return $this->seoSetting->get($name, $default);
    }

    /**
     * 모든 SEO 설정을 조회합니다.
     *
     * @return array<string, mixed> 전체 설정 배열
     */
    public function retrieveAll(): array
    {
        return $this->seoSetting->getAll();
    }

    /**
     * 사이트 대표 이미지를 조회합니다.
     *
     * @return Image|null 미디어 객체 (없으면 null)
     */
    public function findSiteImage(): ?Image
    {
        return $this->seoSetting->getSiteImage();
    }

    /**
     * SEO 설정을 수정(업데이트)합니다.
     *
     * @param array<string, mixed> $data 변경할 설정 데이터
     * @param Image|null $image 대표 이미지 (선택 사항)
     */
    public function update(array $data, ?Image $image = null): void
    {
        // 설정 데이터 저장
        $this->seoSetting->set($data);

        // 이미지가 전달된 경우 설정
        if ($image instanceof Image) {
            $this->seoSetting->setSiteImage($image);
        }
    }
}
