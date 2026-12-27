<?php

/**
 * Trait ValidatesRequests
 *
 * @category    Http
 * @package     Xpressengine\Http\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Http\Concerns;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Foundation\Precognition;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use Xpressengine\Translation\Translator;

/**
 * Trait ValidatesRequests
 *
 * XE request 인스턴스에 Laravel 스타일 validation entry point를 제공한다.
 *
 * - 현재 request 자신의 입력으로 validator를 생성한다.
 * - XE 원본 입력 스냅샷(originAll)을 검증 입력으로 사용한다.
 * - 규칙 key를 기준으로 기본 다국어 attribute 이름을 구성한다.
 *
 * @category    Http
 * @package     Xpressengine\Http\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait ValidatesRequests
{
    /**
     * 현재 request 입력을 즉시 검증한다.
     *
     * @param array<string, mixed> $rules
     * @param array<string, string> $messages
     * @param array<string, string> $customAttributes
     *
     * @return array<string, mixed>
     *
     * @throws BindingResolutionException
     * @throws ValidationException
     */
    public function validate(array $rules, array $messages = [], array $customAttributes = []): array
    {
        // XE request는 변경된 현재 입력이 아니라 원본 스냅샷과 번역된 attribute 이름 기준으로 validator를 구성한다.
        /** @var Validator $validator */
        $validator = $this->getValidationFactory()->make(
            data: $this->validationInput(),
            rules: $rules,
            messages: $messages,
            attributes: $this->validationAttributes(
                $rules,
                $customAttributes,
            ),
        );

        if ($this->isPrecognitive()) {
            $afterValidationHook = Precognition::afterValidationHook($this);
            $precognitiveRules = $this->filterPrecognitiveRules(
                $validator->getRulesWithoutPlaceholders(),
            );

            $validator->after($afterValidationHook);
            $validator->setRules($precognitiveRules);
        }

        return $validator->validate();
    }

    /**
     * 지정한 error bag 이름으로 현재 request 입력을 검증한다.
     *
     * @param array<string, mixed> $rules
     * @param array<string, string> $messages
     * @param array<string, string> $customAttributes
     *
     * @return array<string, mixed>
     *
     * @throws BindingResolutionException
     * @throws ValidationException
     */
    public function validateWithBag(
        string $errorBag,
        array $rules,
        array $messages = [],
        array $customAttributes = [],
    ): array {
        try {
            return $this->validate($rules, $messages, $customAttributes);
        } catch (ValidationException $exception) {
            $exception->errorBag = $errorBag;

            throw $exception;
        }
    }

    /**
     * 기본 번역 attribute 이름과 호출부 custom attribute를 병합한다.
     *
     * @param array<string, mixed> $rules
     * @param array<string, string> $customAttributes
     *
     * @return array<string, string>
     *
     * @throws BindingResolutionException
     */
    protected function validationAttributes(array $rules, array $customAttributes = []): array
    {
        $translatedAttributes = [];

        foreach (array_keys($rules) as $key) {
            $translationKey = $this->validationTranslationNamespace().'::'.Str::camel($key);

            $translatedAttributes[$key] = $this->resolveTranslator()->get($translationKey);
        }

        return array_merge($translatedAttributes, $customAttributes);
    }

    /**
     * XE request는 정제/병합 이후가 아닌 생성 시점 원본 입력으로 검증한다.
     *
     * @return array<string, mixed>
     */
    protected function validationInput(): array
    {
        return $this->originAll();
    }

    /**
     * validation attribute 번역에 사용할 기본 네임스페이스를 반환한다.
     */
    protected function validationTranslationNamespace(): string
    {
        return 'xe';
    }

    /**
     * Laravel validator factory를 컨테이너에서 해석한다.
     *
     * @throws BindingResolutionException
     */
    protected function getValidationFactory(): Factory
    {
        return app()->make(Factory::class);
    }

    /**
     * validation attribute 번역에 사용할 XE translator를 해석한다.
     *
     * @throws BindingResolutionException
     */
    protected function resolveTranslator(): Translator
    {
        return app()->make(Translator::class);
    }
}
