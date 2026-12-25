<?php

/**
 * Class SkinEntity
 *
 * @category    Skin
 * @package     Xpressengine\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use Xpressengine\Skin\Constructs\AbstractSkin;

/**
 * Class SkinEntity
 *
 * 등록된 Skin runtime instance와 component 메타데이터 접근을 함께 제공한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @method mixed getSettingsURI()
 * @method bool|null support(string $version)
 * @method AbstractSkin setData($data)
 * @method AbstractSkin setView($view)
 * @method mixed render()
 */
final class SkinEntity implements Arrayable, Jsonable
{
    /**
     * Factory에서 생성한 runtime Skin component를 보관한다.
     */
    public function __construct(
        protected AbstractSkin $skin,
    ) {
    }

    /**
     * Entity 외부 API로 남아 있는 Skin method 호출을 실제 Skin instance로 전달한다.
     */
    public function __call(string $method, array $arguments): mixed
    {
        return call_user_func_array(
            [$this->getSkin(), $method],
            $arguments,
        );
    }

    /**
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    public function getId(): string
    {
        return (string) $this->skinClass()::getId();
    }

    public function getClass(): string
    {
        return $this->skinClass();
    }

    /**
     * Skin component 메타데이터에서 표시 이름을 읽는다.
     */
    public function getTitle(): mixed
    {
        $class = $this->skinClass();

        return $class::getTitle();
    }

    /**
     * Skin component 메타데이터에서 설명을 읽는다.
     */
    public function getDescription(): mixed
    {
        $class = $this->skinClass();

        return $class::getDescription();
    }

    /**
     * Skin component 메타데이터에서 대표 screenshot 정보를 읽는다.
     */
    public function getScreenshot(): mixed
    {
        $class = $this->skinClass();

        return $class::getScreenshot();
    }

    /**
     * Skin class가 desktop 출력을 지원하는지 확인한다.
     */
    public function supportDesktop(): bool
    {
        $class = $this->skinClass();

        return $class::supportDesktop();
    }

    /**
     * Skin class가 desktop 전용인지 확인한다.
     *
     * @noinspection PhpUnused
     */
    public function supportDesktopOnly(): bool
    {
        $class = $this->skinClass();

        return $class::supportDesktopOnly();
    }

    /**
     * Skin class가 mobile 출력을 지원하는지 확인한다.
     */
    public function supportMobile(): bool
    {
        $class = $this->skinClass();

        return $class::supportMobile();
    }

    /**
     * Skin class가 mobile 전용인지 확인한다.
     *
     * @noinspection PhpUnused
     */
    public function supportMobileOnly(): bool
    {
        $class = $this->skinClass();

        return $class::supportMobileOnly();
    }

    /**
     * Skin instance의 설정값을 조회하거나 교체한다.
     */
    public function setting(?array $config = null): ?array
    {
        return $this->getSkin()->setting($config);
    }

    /**
     * 저장 전 설정값 보정 규칙을 Skin instance에 위임한다.
     */
    public function resolveSetting(array $config): array
    {
        return $this->getSkin()->resolveSetting($config);
    }

    /**
     * Skin instance에 설정 화면 렌더링을 위임한다.
     *
     * @noinspection PhpMixedReturnTypeCanBeReducedInspection
     */
    public function renderSetting(array $args = []): mixed
    {
        return $this->getSkin()->renderSetting($args);
    }

    /**
     * Factory에서 생성한 Skin instance를 반환한다.
     */
    public function getSkin(): AbstractSkin
    {
        return $this->skin;
    }

    /**
     * Entity 메타데이터를 배열 표현으로 제공한다.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->getId(),
            'title' => $this->getTitle(),
            'class' => $this->getClass(),
            'description' => $this->getDescription(),
            'screenshot' => $this->getScreenshot(),
        ];
    }

    /**
     * Entity 메타데이터를 JSON 문자열로 직렬화한다.
     */
    public function toJson($options = 0): string
    {
        return (string) json_encode($this->toArray(), $options);
    }

    /**
     * Runtime Skin component의 class-string을 반환한다.
     *
     * @return class-string<AbstractSkin>
     */
    private function skinClass(): string
    {
        return $this->skin::class;
    }
}
