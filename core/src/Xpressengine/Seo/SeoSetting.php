<?php

/**
 * Class SeoSetting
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

use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Image;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Storage\Storage;

/**
 * Class SeoSetting
 *
 * SEO 설정 관리 클래스.
 *
 * SEO 관련 전역 설정 정보를 관리합니다.
 * 설정의 저장, 조회, 그리고 사이트 대표 이미지(오픈 그래프용)와 같은 미디어 리소스와의 연동을 처리합니다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SeoSetting
{
    /**
     * SEO 설정이 저장되는 config 키.
     */
    private string $key = 'seo';

    /**
     * 한 번 로드한 설정 엔티티를 캐시한다.
     */
    private ?ConfigEntity $configEntity = null;

    /**
     * 사이트 대표 이미지를 지연 로드한 뒤 재사용한다.
     */
    private ?Image $image = null;

    /**
     * 설정 존재 여부를 캐시해 중복 조회를 줄인다.
     */
    private ?bool $exists = null;

    private ?string $cacheSite = null;

    public function __construct(
        private readonly ConfigManager $configManager,
        private readonly Storage $storage,
        private readonly FileRepository $fileRepository,
        private readonly MediaManager $mediaManager,
        private readonly Keygen $keygen,
    ) {
    }

    /**
     * SEO 설정 정보가 존재하는지 확인한다.
     */
    public function exists(): bool
    {
        $this->synchronizeSite();

        if (filled($this->configEntity)) {
            return true;
        }

        if (blank($config = $this->configManager->get($this->key))) {
            return false;
        }

        $this->configEntity = $config;

        return true;
    }

    /**
     * SEO 설정 값을 조회한다.
     *
     * @param string $name 설정 키 이름
     * @param mixed $default 설정이 없을 경우 반환할 기본값
     */
    public function get(string $name, mixed $default = null): mixed
    {
        $this->synchronizeSite();

        if ($this->exists === null) {
            $this->exists = $this->exists();
        }

        $value = $this->exists && $this->configEntity instanceof ConfigEntity
            ? $this->configEntity->get($name)
            : $default;

        if (filled($value)) {
            return $value;
        }

        return $default;
    }

    /**
     * 한 번에 전체 SEO 설정 스냅샷이 필요한 화면을 위해 설정 배열을 반환한다.
     *
     * @return array<string, mixed>
     */
    public function getAll(): array
    {
        $this->synchronizeSite();

        if ($this->exists === null) {
            $this->exists = $this->exists();
        }

        return $this->exists && $this->configEntity instanceof ConfigEntity
            ? $this->configEntity->all()
            : [];
    }

    /**
     * SEO 설정 정보를 저장한다.
     *
     * 설정 저장 시 UUID가 없다면 새로 생성하여 부여합니다.
     *
     * @param array<string, mixed> $data 저장할 설정 데이터
     */
    public function set(array $data): void
    {
        $this->synchronizeSite();
        $this->configEntity = $this->configManager->set($this->key, $data);

        if (! $this->configEntity->get('uuid')) {
            $this->configEntity->set('uuid', $this->keygen->generate());

            $this->configManager->modify($this->configEntity);
        }

        $this->exists = true;
    }

    /**
     * 사이트 대표 이미지를 반환한다.
     *
     * 설정된 UUID와 연결된 파일(미디어)을 찾아 이미지 객체로 반환합니다.
     */
    public function getSiteImage(): ?Image
    {
        $this->synchronizeSite();

        if (filled($this->image)) {
            return $this->image;
        }

        $uuid = $this->getUuid();

        if ($uuid === null) {
            return null;
        }

        $files = $this->fileRepository->fetchByFileable(
            $uuid,
        );

        if ($files->isEmpty()) {
            return null;
        }

        $file = $files->first();
        $media = $this->mediaManager->make($file);

        if ($media instanceof Image) {
            $this->image = $media;
        }

        return $this->image;
    }

    /**
     * 사이트 대표 이미지를 설정한다.
     *
     * 기존 이미지가 있다면 연결을 해제하고 새로운 이미지를 바인딩합니다.
     *
     * @param Image $image 이미지 인스턴스
     */
    public function setSiteImage(Image $image): void
    {
        $uuid = $this->getUuid();

        if ($uuid === null) {
            return;
        }

        $this->storage->unBindAll($uuid, true);
        $this->storage->bind($uuid, $image);

        $this->image = $image;
    }

    /**
     * SEO 설정 저장과 대표 이미지 바인딩에 필요한 의존성을 주입한다.
     */
    private function synchronizeSite(): void
    {
        $site = app()->bound(SiteHandler::class) ? (string) app(SiteHandler::class)->getCurrentSiteKey() : 'default';

        if ($site !== $this->cacheSite) {
            $this->configEntity = null;
            $this->image = null;
            $this->exists = null;
            $this->cacheSite = $site;
        }
    }

    /**
     * 파일 바인딩에 사용할 설정 UUID를 문자열일 때만 반환한다.
     */
    private function getUuid(): ?string
    {
        $uuid = $this->get('uuid');

        return is_string($uuid) && $uuid !== '' ? $uuid : null;
    }
}
