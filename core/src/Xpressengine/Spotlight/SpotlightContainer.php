<?php

/**
 * Class SpotlightContainer
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Spotlight;

use Psr\Log\LoggerInterface;
use Throwable;
use Xpressengine\Spotlight\Exceptions\SpotlightContainerException;
use Xpressengine\Spotlight\Importers\Concerns\SpotlightImporter;

/**
 * Class SpotlightContainer
 *
 * Spotlight 엔티티 저장소와 importer 해석 경계를 함께 제공하는 도메인 컨테이너다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SpotlightContainer
{
    private readonly SpotlightEntityCollection $entityCollection;

    /**
     * @var array<string, SpotlightImporter>
     */
    private array $importers = [];

    /**
     * Spotlight 엔티티 저장소를 초기화한다.
     */
    public function __construct(
        private readonly ?LoggerInterface $logger = null,
    ) {
        $this->entityCollection = new SpotlightEntityCollection();
    }

    /**
     * 주어진 식별자로 저장된 엔티티가 이미 있는지 확인한다.
     */
    public function has(string $key): bool
    {
        return $this->entityCollection->has($key);
    }

    /**
     * 식별자로 엔티티를 조회하고, 없으면 기본값을 반환한다.
     */
    public function find(string $key, mixed $default = null): mixed
    {
        return $this->entityCollection->get($key, $default);
    }

    /**
     * 저장된 모든 엔티티를 반환하고, 필요하면 키워드로 필터링한다.
     */
    public function all(?string $keyword = null): SpotlightEntityCollection
    {
        if ($keyword === null || $keyword === '') {
            return $this->entityCollection;
        }

        return $this->entityCollection->filterByKeyword($keyword);
    }

    /**
     * 주어진 링크를 가리키는 첫 번째 Spotlight 엔티티를 찾는다.
     */
    public function findFirstByLink(string $link): ?SpotlightEntity
    {
        return $this->entityCollection
            ->filterByLink($link)
            ->first();
    }

    /**
     * 제목과 설명을 대상으로 대소문자 구분 없는 부분 문자열 검색을 수행한다.
     */
    public function search(?string $keyword = null): SpotlightEntityCollection
    {
        return $this->all($keyword);
    }

    /**
     * 입력값을 importer 경계에서 정규화한 뒤 Spotlight 엔티티 저장소에 반영한다.
     *
     * [Resilience]
     * - Importer가 예외를 던져도 전체 Spotlight 빌드 파이프라인은 중단하지 않는다.
     * - 실패 항목은 경고 로그만 남기고 건너뛴다.
     */
    public function add(mixed $value, ?string $importerKey = null): void
    {
        try {
            $entities = $this->convertToEntity($value, $importerKey);
        } catch (Throwable $throwable) {
            $this->logImportFailure($throwable, $importerKey);

            return;
        }

        if (! is_array($entities)) {
            $entities = [$entities];
        }

        foreach ($entities as $entity) {
            if (! $entity instanceof SpotlightEntity) {
                $this->logImportFailure(SpotlightContainerException::invalidEntity(), $importerKey);

                continue;
            }

            $this->entityCollection->put(
                $entity->getId(),
                $entity,
            );
        }
    }

    /**
     * 안정적인 조회 키 아래에 importer를 등록한다.
     */
    public function addImporter(string $key, SpotlightImporter $spotlightImporter): void
    {
        $this->importers[$key] = $spotlightImporter;
    }

    /**
     * Importer 실패가 전체 Spotlight 동작을 중단시키지 않도록 경고 로그를 남긴다.
     */
    private function logImportFailure(Throwable $throwable, ?string $importerKey = null): void
    {
        $this->logger?->warning(
            'Failed to import spotlight entity. The item was skipped.',
            [
                'importer_key' => $importerKey,
                'exception' => $throwable,
            ],
        );
    }

    /**
     * 명시적으로 지정했거나 자동 탐지한 importer에 정규화를 위임한다.
     *
     * @return SpotlightEntity|array<int, SpotlightEntity>|mixed
     *
     * @throws SpotlightContainerException 명시한 importer 키가 등록되지 않았을 때
     */
    private function convertToEntity(mixed $value, ?string $importerKey = null): mixed
    {
        // importer 키가 명시되면 해당 importer를 우선 사용하고, 없으면 입력값 기준으로 처리 가능한 importer를 탐색한다.
        $importer = $importerKey !== null
            ? $this->importers[$importerKey] ?? null
            : $this->getImporterByValue($value);

        if ($importerKey !== null && $importer === null) {
            throw SpotlightContainerException::missingImporter($importerKey);
        }

        return $importer !== null ? $importer->convert($value) : $value;
    }

    /**
     * 주어진 값을 지원하는 첫 번째 등록 importer를 찾는다.
     */
    private function getImporterByValue(mixed $value): ?SpotlightImporter
    {
        foreach ($this->importers as $importer) {
            if ($importer->isValid($value)) {
                return $importer;
            }
        }

        return null;
    }
}
