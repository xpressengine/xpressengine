<?php

/**
 * Class WidgetBoxPresenterStore
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Stores;

use InvalidArgumentException;
use Xpressengine\Register\Container;
use Xpressengine\Widget\Presenters\Contracts\PresenterInterface;

/**
 * Class WidgetBoxPresenterStore
 *
 * WidgetBox presenter registry 값을 검증 가능한 presenter class 목록으로 정규화한다.
 *
 * Register container는 plugin/provider가 공유하는 느슨한 저장소이므로,
 * 이 store에서 PresenterInterface 계약과 중복 제거 규칙을 먼저 적용한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class WidgetBoxPresenterStore
{
    /**
     * Register container에 WidgetBox presenter 목록을 저장하는 registry key다.
     *
     * Handler와 provider가 같은 registry 경계를 바라보도록 key를 한 곳에 고정한다.
     */
    private const string REGISTER_KEY = 'widget/presenter';

    /**
     * Presenter 목록을 보관하는 Register container 경계를 주입받는다.
     */
    public function __construct(
        private Container $container,
    ) {
    }

    /**
     * WidgetBox 편집 UI에서 선택 가능한 presenter class-string을 registry에 추가한다.
     *
     * 유효하지 않은 presenter는 조용히 무시하지 않고 즉시 예외로 알려,
     * plugin/provider 등록 오류가 편집 UI 렌더링 시점까지 지연되지 않게 한다.
     *
     * @param class-string<PresenterInterface> $presenterClass
     *
     * @throws InvalidArgumentException PresenterInterface를 구현하지 않는 class-string이 전달된 경우
     */
    public function pushPresenter(string $presenterClass): void
    {
        $normalizedPresenterClass = $this->normalizePresenterClass($presenterClass);

        if ($normalizedPresenterClass === null) {
            throw new InvalidArgumentException(sprintf(
                'Presenter class must implement %s. Given: %s',
                PresenterInterface::class,
                $presenterClass,
            ));
        }

        if (in_array($normalizedPresenterClass, $this->resolvePresenters(), true)) {
            return;
        }

        $this->container->push(self::REGISTER_KEY, $normalizedPresenterClass);
    }

    /**
     * registry 오염값을 제거하고 중복 없는 presenter 목록을 반환한다.
     *
     * 조회 경로에서는 잘못된 외부 값을 예외로 승격하지 않고 제외해,
     * 이미 저장된 legacy 값이 WidgetBox 편집 UI 전체를 중단시키지 않게 한다.
     *
     * @return array<int, class-string<PresenterInterface>>
     */
    public function resolvePresenters(): array
    {
        $presenters = $this->container->get(self::REGISTER_KEY, []);

        if (! is_array($presenters)) {
            return [];
        }

        $resolved = [];

        foreach ($presenters as $presenterClass) {
            // Register container에는 외부 확장 값이 섞일 수 있으므로 검증 가능한 presenter만 노출한다.
            if (
                ! is_string($presenterClass)
                || ($normalizedPresenterClass = $this->normalizePresenterClass($presenterClass)) === null
            ) {
                continue;
            }

            $resolved[$normalizedPresenterClass] = true;
        }

        return array_keys($resolved);
    }

    /**
     * presenter 후보를 FQCN 형태로 정리하고 PresenterInterface 계약을 검증한다.
     *
     * class-string 존재 여부와 상속 관계를 함께 확인해 caller가 별도 reflection 검사를 하지 않게 한다.
     *
     * @return class-string<PresenterInterface>|null
     */
    private function normalizePresenterClass(string $presenterClass): ?string
    {
        $normalizedPresenterClass = ltrim(trim($presenterClass), '\\');

        return is_a($normalizedPresenterClass, PresenterInterface::class, true)
            ? $normalizedPresenterClass
            : null;
    }
}
