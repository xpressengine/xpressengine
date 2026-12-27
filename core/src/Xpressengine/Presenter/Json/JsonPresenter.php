<?php

/**
 * Class JsonPresenter
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Json
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Json;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use InvalidArgumentException;
use JsonSerializable;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Presenter\Presenter;

/**
 * Class JsonPresenter
 *
 * Presenter view data를 JSON 응답 문자열로 직렬화하는 renderer다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Json
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @implements Arrayable<string, mixed>
 */
class JsonPresenter implements Arrayable, Jsonable, Presentable
{
    private const string FORMAT = 'json';

    public function __construct(
        private readonly Presenter $presenter,
    ) {
    }

    /**
     * Illuminate\Http\Request::initializeFormats() 에서 정의된 formats 에서 하나의 format
     */
    public static function format(): string
    {
        return self::FORMAT;
    }

    /**
     * 정규화된 presenter payload를 JSON 문자열로 직렬화한다.
     *
     * @throws InvalidArgumentException JSON encoding 실패로 최종 응답 문자열을 만들 수 없을 때
     */
    public function toJson($options = 0): string
    {
        $normalizedData = $this->normalizeData(
            $this->toArray(),
        );

        $json = json_encode(
            $normalizedData,
            $options,
        );

        if ($json === false) {
            throw new InvalidArgumentException(
                json_last_error_msg(),
            );
        }

        return $json;
    }

    /**
     * Presentable 계약에 맞춰 JSON 문자열을 바로 반환한다.
     */
    public function render(): string
    {
        return $this->toJson();
    }

    /**
     * presenter가 보관한 현재 view data를 배열로 반환한다.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->presenter->getData();
    }

    /**
     * JSON 직렬화 가능한 배열 구조로 데이터를 재귀 정규화한다.
     */
    private function normalizeData(mixed $data): mixed
    {
        if (is_array($data)) {
            foreach ($data as $key => $item) {
                $data[$key] = $this->normalizeData($item);
            }

            return $data;
        }

        if (is_object($data)) {
            return $this->normalizeData(
                $this->normalizeObject($data),
            );
        }

        return $data;
    }

    /**
     * Arrayable/Jsonable/JsonSerializable 우선순위로 객체를 JSON 안전 데이터로 축소한다.
     */
    private function normalizeObject(object $data): mixed
    {
        if ($data instanceof Jsonable) {
            return json_decode($data->toJson(), associative: true);
        }

        if ($data instanceof JsonSerializable) {
            return $data->jsonSerialize();
        }

        if ($data instanceof Arrayable) {
            return $data->toArray();
        }

        if (method_exists($data, method: 'getAttributes')) {
            return $data->getAttributes();
        }

        return (array) $data;
    }
}
