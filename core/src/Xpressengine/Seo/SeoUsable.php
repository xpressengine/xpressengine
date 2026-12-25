<?php

/**
 * Interface SeoUsable
 *
 * @category    Seo
 * @package     Xpressengine\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Seo;

use Xpressengine\Media\Models\Image;
use Xpressengine\Media\Models\Media;
use Xpressengine\Storage\Models\File;
use Xpressengine\User\UserInterface;

/**
 * Interface SeoUsable
 *
 * SEO 정보 제공 인터페이스.
 *
 * 이 인터페이스를 구현하는 객체(주로 모델이나 프레젠터)는
 * SEO 메타 태그 생성에 필요한 정보(제목, 설명, 키워드, URL, 이미지 등)를 제공할 수 있습니다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface SeoUsable
{
    /**
     * 브라우저 타이틀과 Open Graph 제목 계산의 기본이 될 콘텐츠 제목을 반환한다.
     *
     * @return string|null
     */
    public function getTitle();

    /**
     * 검색 결과 설명과 소셜 공유 설명에 사용할 본문 요약을 반환한다.
     *
     * @return string|null
     */
    public function getDescription();

    /**
     * 키워드 메타 태그로 내보낼 값을 문자열 또는 목록 형태로 반환한다.
     *
     * @return string|array<int, string>|null
     *
     * @phpstan-return string|array<int, string>|null
     */
    public function getKeyword();

    /**
     * 현재 콘텐츠의 대표 URL을 반환한다.
     *
     * @return string|null
     */
    public function getUrl();

    /**
     * 작성자 이름 또는 사용자 객체를 반환해 author 메타 계산에 사용한다.
     *
     * @return string|UserInterface|null
     */
    public function getAuthor();

    /**
     * 메타 태그 렌더러가 정규화할 수 있는 이미지 소스를 반환한다.
     *
     * @return array<int, array<string, mixed>|File|Image|Media|string>
     *
     * @phpstan-return array<int, array<string, mixed>|File|Image|Media|string>
     */
    public function getImages();
}
