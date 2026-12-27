<?php

/**
 * Class FormDatetime
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\UIObjects\Form;

use Illuminate\Support\Arr;

/**
 * Class FormDatetime
 *
 * 날짜/시간 입력에 공통 포맷 메타를 보관하는 FormText 기반 추상 클래스다.
 *
 * - dateFormat 인자를 받아 저장하고, 입력 타입과 렌더는 상위 FormText에 위임한다.
 * - 화면 표시 전용 메타는 렌더 속성에서 제외되도록 정규화한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FormDatetime extends FormText
{
    /**
     * UIObject 레지스트리 식별자다.
     */
    protected static string $id = 'uiobject/xpressengine@formDatetime';

    /**
     * 날짜/시간 포맷 기본값이다.
     */
    protected string $dateFormat = 'Y-m-d H:i:s';

    /**
     * 현재 포맷 기준 날짜/시간 picker 사용 여부를 계산해 둔다.
     */
    protected bool $useDatepicker = false;

    /**
     * 현재 포맷 기준 날짜/시간 picker 사용 여부를 계산해 둔다.
     */
    protected bool $useTimepicker = false;

    /**
     * 시간 선택기 스크립트 바인딩용 suffix 키다.
     */
    protected string $scriptSpecific = '';

    /**
     * 원본 인자를 저장해 화면용 포맷 메타를 정규화한다.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(array $args = [])
    {
        if (! array_key_exists('dateFormat', $args)) {
            $args['dateFormat'] = $this->dateFormat;
        }

        parent::__construct($args);
    }

    /**
     * UIObject 식별자에서 안전하게 unique suffix를 만든다.
     *
     * @param array<string, mixed> $arguments
     */
    public function generateScriptSpecific(array $arguments): string
    {
        $sequence = (string) self::seq();

        $domName = Arr::get($arguments, key: 'name');

        if (is_string($domName) && $domName !== '') {
            return $domName.$sequence;
        }

        $domId = Arr::get($arguments, key: 'id');

        if (is_string($domId) && $domId !== '') {
            return $domId.$sequence;
        }

        return $sequence;
    }

    /**
     * 원본 인자를 저장해 화면용 포맷 메타를 정규화한다.
     *
     * @param array<string, mixed> $args
     */
    protected function initializeProperties(array $args): void
    {
        $this->dateFormat = (string) Arr::get($args, 'dateFormat');

        $this->useDatepicker = str_contains($this->dateFormat, 'Y')
            || str_contains($this->dateFormat, 'm')
            || str_contains($this->dateFormat, 'd');

        $this->useTimepicker = str_contains($this->dateFormat, 'H')
            || str_contains($this->dateFormat, 'i')
            || str_contains($this->dateFormat, 's');

        $this->scriptSpecific = $this->generateScriptSpecific($args);

        unset($args['dateFormat']);

        parent::initializeProperties($args);
    }
}
