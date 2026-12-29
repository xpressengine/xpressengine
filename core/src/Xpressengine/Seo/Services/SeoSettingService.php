<?php

/**
 * Class SeoSettingService
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @noinspection PhpUnused */

declare(strict_types=1);

namespace Xpressengine\Seo\Services;

use Xpressengine\Media\Models\Image;
use Xpressengine\Media\Models\Media;
use Xpressengine\Seo\Actions\ManageSeoSettingAction;

/**
 * Class SeoSettingService
 *
 * SEO 설정 서비스.
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SeoSettingService
{
    /**
     * 컨트롤러가 사용할 얇은 SEO 설정 서비스 진입점을 구성한다.
     */
    public function __construct(
        private ManageSeoSettingAction $manageSeoSettingAction,
    ) {
    }

    /**
     * SEO 설정을 조회합니다.
     *
     * @param string $name 설정 키
     * @param mixed $default 기본값
     *
     * @return mixed 설정 값
     */
    public function retrieve(string $name, mixed $default = null): mixed
    {
        return $this->manageSeoSettingAction->retrieve($name, $default);
    }

    /**
     * 모든 SEO 설정을 조회합니다.
     *
     * @return array<string, mixed>
     */
    public function retrieveAll(): array
    {
        return $this->manageSeoSettingAction->retrieveAll();
    }

    /**
     * 사이트 대표 이미지를 반환합니다.
     */
    public function findSiteImage(): ?Media
    {
        return $this->manageSeoSettingAction->findSiteImage();
    }

    /**
     * SEO 설정을 변경합니다.
     *
     * @param array<string, mixed> $data 설정 데이터
     * @param Image|null $image 대표 이미지
     */
    public function update(array $data, ?Image $image = null): void
    {
        $this->manageSeoSettingAction->update($data, $image);
    }
}
