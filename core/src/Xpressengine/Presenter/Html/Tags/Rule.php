<?php

/**
 * Class Rule
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Html\Tags;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationRuleParser;
use Illuminate\Validation\Validator;
use Xpressengine\Presenter\Html\Tags\Concerns\EmptyStringTrait;

/**
 * Class Rule
 *
 * 서버 측 Laravel Validation Rule 을
 * 프론트엔드에서 사용할 수 있는 형식(JSON)으로 변환·노출하는 Presenter 클래스.
 *
 * 주요 책임:
 * - 입력된 validation rule 정의를 정규화
 * - Laravel rule 표현을 문자열 기반 rule 표현으로 변환
 * - 여러 rule 그룹을 전역(static) 상태로 관리
 * - 필요한 validator 메시지 translation 키를 자동 등록
 *
 * NOTE:
 * - 이 클래스는 전역(static) 상태를 사용한다.
 * - 개별 인스턴스는 "하나의 rule 그룹"을 의미한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Rule
{
    use EmptyStringTrait;

    /**
     * JSON 문자열이 `<script>` 컨텍스트를 탈출하지 않도록 문자를 hex escape 한다.
     */
    private const int JSON_FLAGS = JSON_THROW_ON_ERROR
        | JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT;

    /**
     * 등록된 rule 그룹 목록.
     *
     * key   : rule name
     * value : Rule instance
     *
     * @var array<string, Rule>
     */
    private static array $ruleList = [];

    /**
     * Translation 키가 이미 로드되었는지 여부.
     */
    private static bool $loaded = false;

    /**
     * 현재 Rule 인스턴스가 관리하는 rule 목록.
     *
     * key   : field name
     * value : pipe(|) 로 연결된 rule 문자열
     *
     * @var array<string, string>
     */
    private array $rules;

    /**
     * validation rule 그룹을 생성하고 static registry에 등록한다.
     *
     * Laravel Collection 또는 array rule 정의를 동일한 내부 표현으로 정규화한 뒤,
     * 프론트엔드 validator가 읽을 수 있는 pipe 문자열로 컴파일한다.
     *
     * @param array<string, mixed>|Collection<string, mixed> $rules
     */
    public function __construct(string $ruleName, array|Collection $rules)
    {
        $rules = $this->normalizeRules($rules);
        $rules = $this->compileRules($rules);

        $this->rules = $rules;
        self::$ruleList[$ruleName] = $this;

        // Translation 생성
        $this->ensureValidatorTranslations();
    }

    /**
     * static rule 저장소와 로드 상태를 초기화한다.
     *
     * 요청 시작 또는 테스트 격리 시 이전 validation rule과 translation 로드 상태를 제거한다.
     */
    public static function init(): void
    {
        self::$ruleList = [];
        self::$loaded = false;
    }

    /**
     * 등록된 모든 rule 그룹을 JSON 문자열로 출력한다.
     *
     * 프론트엔드에서 그대로 사용할 수 있는 ruleName/rules 배열 구조로 변환한다.
     *
     * 반환 구조:
     * [
     *   {
     *     'ruleName': 'register',
     *     'rules': {'field': 'required|string'}
     *   }
     * ]
     */
    public static function output(): string
    {
        $output = [];

        foreach (self::$ruleList as $ruleName => $rule) {
            $output[] = [
                'ruleName' => $ruleName,
                'rules' => $rule->render(),
            ];
        }

        return json_encode($output, flags: self::JSON_FLAGS);
    }

    /**
     * 등록된 rule 그룹을 PHP 배열 형태로 반환한다.
     *
     * JSON 인코딩 전 상태를 검사하거나 테스트할 때 사용한다.
     *
     * @return array<string, array<string, string>>
     */
    public static function getRuleList(): array
    {
        return array_map(
            static fn (Rule $rule): array => $rule->getRules(),
            self::$ruleList,
        );
    }

    /**
     * 현재 rule 그룹의 컴파일된 rule 목록을 반환한다.
     *
     * @return array<string, string>
     */
    public function getRules(): array
    {
        return $this->rules;
    }

    /**
     * 현재 rule 그룹을 출력용 배열로 반환한다.
     *
     * 개별 Rule 인스턴스는 JSON을 직접 만들지 않고,
     * static output() 단계에서 ruleName과 함께 묶인다.
     *
     * @return array<string, string>
     */
    public function render(): array
    {
        return $this->rules;
    }

    /**
     * Collection 기반 rule 정의를 배열로 변환한다.
     *
     * 이후 컴파일 단계는 배열 입력만 다루도록 경계를 좁힌다.
     *
     * @param array<string, mixed>|Collection<string, mixed> $rules
     *
     * @return array<string, mixed>
     */
    private function normalizeRules(array|Collection $rules): array
    {
        return $rules instanceof Collection
            ? $rules->toArray()
            : $rules;
    }

    /**
     * Laravel validation rule 정의를 프론트엔드 전달용 pipe 문자열로 컴파일한다.
     *
     * Laravel 정규화 결과 중 문자열 규칙만 내보낸다.
     * 실행 가능한 규칙 객체는 브라우저용 문자열로 변환하지 않고 서버에서 검증한다.
     *
     * @param array<string, mixed> $rules
     *
     * @return array<string, string>
     */
    private function compileRules(array $rules): array
    {
        $compiled = [];

        /** @var Validator $validator */
        $validator = validator([], $rules);

        foreach ($validator->getRules() as $field => $fieldRules) {
            $tokens = [];

            foreach ($fieldRules as $rule) {
                if (! is_string($rule)) {
                    continue;
                }

                [$method, $parameters] = ValidationRuleParser::parse($rule);
                $method = Str::snake($method);
                $tokens[] = $parameters === []
                    ? $method
                    : $method.':'.implode(',', $parameters);
            }

            if ($tokens !== []) {
                $compiled[$field] = implode('|', $tokens);
            }
        }

        return $compiled;
    }

    /**
     * 프론트엔드 validator가 필요로 하는 기본 translation key를 한 번만 등록한다.
     *
     * Rule 그룹이 여러 번 생성되어도 동일 요청 안에서 translation key 등록은 중복 수행하지 않는다.
     */
    private function ensureValidatorTranslations(): void
    {
        if (self::$loaded) {
            return;
        }

        self::$loaded = true;

        new Translation([
            'xe::validatorRequired',
            'xe::validatorAlphabetAndNumber',
            'xe::validatorMin',
            'xe::validatorBetween',
        ]);
    }
}
