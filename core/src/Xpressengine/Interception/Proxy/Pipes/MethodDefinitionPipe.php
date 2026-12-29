<?php

/**
 * Class MethodDefinitionPipe
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy\Pipes
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Proxy\Pipes;

use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;
use SensitiveParameter;
use Xpressengine\Interception\Exceptions\InvalidClassCodeException;
use Xpressengine\Interception\Proxy\Contracts\ProxyPipe;
use Xpressengine\Interception\Proxy\ProxyConfig;

/**
 * Class MethodDefinitionPipe
 *
 * 대상 클래스 메서드 시그니처를 프록시 클래스에 재생성한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy\Pipes
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class MethodDefinitionPipe implements ProxyPipe
{
    private const string PROXY_METHOD_CALL = '$this->_proxyMethodCall';

    /**
     * static/final 메서드를 제외한 공개 메서드를 프록시 본문에 추가한다.
     */
    public function apply(string $code, ProxyConfig $proxyConfig): string
    {
        foreach ($proxyConfig->getTargetMethods() as $reflectionMethod) {
            if ($reflectionMethod->isStatic()) {
                continue;
            }

            if ($reflectionMethod->isFinal()) {
                continue;
            }

            $code = $this->appendToClass(
                $code,
                $this->formatMethodDefinition($reflectionMethod),
            );
        }

        return $code;
    }

    /**
     * ReflectionMethod로부터 선언부와 프록시 본문을 합친 메서드 정의를 만든다.
     */
    private function formatMethodDefinition(ReflectionMethod $reflectionMethod): string
    {
        $methodDefinition = sprintf("\t%s function ", $this->formatModifier($reflectionMethod));
        $methodDefinition .= $reflectionMethod->returnsReference() ? '&' : '';
        $methodDefinition .= $reflectionMethod->getName();
        $methodDefinition .= $this->formatParameterDefinitions($reflectionMethod->getParameters());
        $methodDefinition .= $this->formatReturnTypeDefinition($reflectionMethod);

        return $methodDefinition.$this->formatMethodBody($reflectionMethod);
    }

    /**
     * 메서드의 접근 제어자를 선언부에 들어갈 문자열로 반환한다.
     */
    private function formatModifier(ReflectionMethod $reflectionMethod): string
    {
        return $reflectionMethod->isProtected() ? 'protected' : 'public';
    }

    /**
     * 클래스 닫는 중괄호 바로 앞에 생성된 프록시 메서드 정의를 삽입한다.
     */
    private function appendToClass(string $classCode, string $methodDefinition): string
    {
        $lastBracePosition = strrpos($classCode, '}');

        if ($lastBracePosition === false) {
            throw new InvalidClassCodeException;
        }

        return substr($classCode, 0, $lastBracePosition)."\n".$methodDefinition."\n}\n";
    }

    /**
     * 리플렉션 파라미터 정의를 프록시 메서드 시그니처 문자열로 직렬화한다.
     *
     * @param list<ReflectionParameter> $parameters
     */
    private function formatParameterDefinitions(array $parameters): string
    {
        $parameterDefinitions = array_map(
            $this->formatParameterDefinition(...),
            $parameters,
        );

        return '('.implode(', ', $parameterDefinitions).')';
    }

    /**
     * 참조 전달, variadic, 기본값 규칙을 포함한 단일 파라미터 선언부를 만든다.
     */
    private function formatParameterDefinition(ReflectionParameter $reflectionParameter): string
    {
        $parameterName = ($reflectionParameter->isPassedByReference() ? '&' : '')
            .($reflectionParameter->isVariadic() ? '...' : '')
            .'$'.$reflectionParameter->getName();

        $attribute = $reflectionParameter->getAttributes(SensitiveParameter::class) ? '#[\SensitiveParameter] ' : '';

        return $attribute.trim($this->formatParameterType($reflectionParameter).' '.$parameterName
            .($reflectionParameter->isVariadic() ? '' : $this->formatParameterDefaultValue($reflectionParameter)));
    }

    /**
     * 파라미터 타입이 있을 때만 시그니처에 그대로 직렬화한다.
     */
    private function formatParameterType(ReflectionParameter $reflectionParameter): string
    {
        if (! $reflectionParameter->hasType()) {
            return '';
        }

        return $this->formatReflectionType($reflectionParameter->getType(), $reflectionParameter);
    }

    /**
     * 원본 메서드의 반환 타입 선언을 프록시 메서드 선언부에 그대로 재생성한다.
     */
    private function formatReturnTypeDefinition(ReflectionMethod $reflectionMethod): string
    {
        if (! $reflectionMethod->hasReturnType()) {
            return '';
        }

        return ': '.$this->formatReflectionType(
            $reflectionMethod->getReturnType(),
            $reflectionMethod,
        );
    }

    /**
     * reflection이 제공하는 기본값 또는 optional null 규칙을 선언부 문자열로 변환한다.
     */
    private function formatParameterDefaultValue(ReflectionParameter $reflectionParameter): string
    {
        if ($reflectionParameter->isDefaultValueAvailable()) {
            return ' = '.$this->exportDefaultValue($reflectionParameter->getDefaultValue());
        }

        if ($reflectionParameter->isOptional()) {
            return ' = null';
        }

        return '';
    }

    /**
     * 리플렉션 기본값을 프록시 코드에 삽입 가능한 PHP 표현식으로 직렬화한다.
     */
    private function exportDefaultValue(mixed $value): string
    {
        return var_export($value, true);
    }

    /**
     * named/union/intersection 타입을 원본 선언 의미가 유지되도록 재귀적으로 직렬화한다.
     */
    private function formatReflectionType(
        ReflectionType $reflectionType,
        ReflectionMethod|ReflectionParameter $context,
    ): string {
        if ($reflectionType instanceof ReflectionNamedType) {
            return $this->formatNamedType($reflectionType, $context);
        }

        if ($reflectionType instanceof ReflectionIntersectionType) {
            return implode('&', array_map(
                fn (ReflectionType $reflectionType): string => $this->formatReflectionType(
                    $reflectionType,
                    $context,
                ),
                $reflectionType->getTypes(),
            ));
        }

        if ($reflectionType instanceof ReflectionUnionType) {
            return implode('|', array_map(
                function (ReflectionType $reflectionType) use ($context): string {
                    $formattedType = $this->formatReflectionType($reflectionType, $context);

                    return $reflectionType instanceof ReflectionIntersectionType
                        ? '('.$formattedType.')'
                        : $formattedType;
                },
                $reflectionType->getTypes(),
            ));
        }

        return (string) $reflectionType;
    }

    /**
     * nullable 규칙과 클래스 타입 보정을 반영해 named 타입을 직렬화한다.
     */
    private function formatNamedType(
        ReflectionNamedType $reflectionNamedType,
        ReflectionMethod|ReflectionParameter $context,
    ): string {
        $typeName = $reflectionNamedType->getName();

        if (! $reflectionNamedType->isBuiltin()) {
            $typeName = $this->formatClassTypeName($typeName, $context);
        }

        $canApplyNullable =
            $reflectionNamedType->allowsNull()
            && ! in_array($typeName, [
                'mixed',
                'void',
                'never',
                'null',
            ], true);

        if ($canApplyNullable) {
            return '?'.$typeName;
        }

        return $typeName;
    }

    /**
     * self/parent 같은 상대 타입명을 원본 선언 클래스 기준의 실제 타입명으로 보정한다.
     */
    private function formatClassTypeName(
        string $typeName,
        ReflectionMethod|ReflectionParameter $context,
    ): string {
        if ($typeName === 'static') {
            return $typeName;
        }

        $declaringClass = $context->getDeclaringClass();

        if ($declaringClass === null) {
            return '\\'.ltrim($typeName, '\\');
        }

        if ($typeName === 'self') {
            return '\\'.$declaringClass->getName();
        }

        if ($typeName === 'parent') {
            $parentClass = $declaringClass->getParentClass();

            return $parentClass ? '\\'.$parentClass->getName() : $typeName;
        }

        return '\\'.ltrim($typeName, '\\');
    }

    /**
     * 일반 메서드와 `__call` 매직 메서드에 맞는 프록시 본문 생성 전략을 선택한다.
     */
    private function formatMethodBody(ReflectionMethod $reflectionMethod): string
    {
        $methodBodyParts = $reflectionMethod->getName() === '__call'
            ? $this->generateCallMethodBodyParts($reflectionMethod)
            : $this->generateMethodBodyParts($reflectionMethod);

        return $this->wrapMethodBody($methodBodyParts);
    }

    /**
     * 일반 메서드 호출을 advisor 체인 경유 호출로 변환한다.
     *
     * @return list<string>
     */
    private function generateMethodBodyParts(ReflectionMethod $reflectionMethod): array
    {
        $formattedString = $this->buildArgumentList($reflectionMethod);

        if ($reflectionMethod->returnsReference()) {
            return [
                '$result = '.self::PROXY_METHOD_CALL.sprintf(
                    '(__FUNCTION__, %s);',
                    $formattedString,
                ),
                'return $result;',
            ];
        }

        if ($this->hasReturn($reflectionMethod)) {
            return [
                'return '.self::PROXY_METHOD_CALL.sprintf('(__FUNCTION__, %s);', $formattedString),
            ];
        }

        return [
            self::PROXY_METHOD_CALL.sprintf('(__FUNCTION__, %s);', $formattedString),
        ];
    }

    /**
     * 생성자와 `void` 메서드를 제외하고 호출 결과를 반환해야 하는지 판정한다.
     */
    private function hasReturn(ReflectionMethod $reflectionMethod): bool
    {
        if ($reflectionMethod->isConstructor()) {
            return false;
        }

        if ($reflectionMethod->hasReturnType()) {
            $returnType = $reflectionMethod->getReturnType();

            return ! ($returnType instanceof ReflectionNamedType && in_array(
                $returnType->getName(),
                [
                    'void',
                    'never',
                ],
                true,
            ));
        }

        return true;
    }

    /**
     * `__call`은 실제 메서드명과 인자 배열 구성이 달라 별도 본문을 생성한다.
     *
     * @return list<string>
     */
    private function generateCallMethodBodyParts(ReflectionMethod $reflectionMethod): array
    {
        [$method, $arguments] = $reflectionMethod->getParameters();
        $call = sprintf(
            '%s($%s, [$%s], true);',
            self::PROXY_METHOD_CALL,
            $method->getName(),
            $arguments->getName(),
        );

        return [$this->hasReturn($reflectionMethod) ? 'return '.$call : $call];
    }

    /**
     * 호출 시그니처에 맞춰 advisor 체인으로 넘길 인자 배열 표현식을 생성한다.
     */
    private function buildArgumentList(ReflectionMethod $reflectionMethod): string
    {
        $parameters = $reflectionMethod->getParameters();

        if ($reflectionMethod->isVariadic()) {
            $variadic = '$'.array_pop($parameters)->getName();

            if (! $parameters) {
                return $variadic;
            }
        }

        $fixed = [];
        $hasReferences = false;

        foreach ($parameters as $parameter) {
            $byReference = $parameter->isPassedByReference();
            $hasReferences = $hasReferences || $byReference;
            $fixed[] = ($byReference ? '&$' : '$').$parameter->getName();
        }

        if (! isset($variadic) && ! $hasReferences) {
            return 'func_get_args()';
        }

        // 생략한 기본값은 어드바이스와 원본 메소드에도 넘기지 않는다.
        $arguments = '['.implode(', ', $fixed).']';

        if (count($parameters) > $reflectionMethod->getNumberOfRequiredParameters()) {
            $arguments = "array_slice({$arguments}, 0, func_num_args())";
        }

        return isset($variadic)
            ? "array_merge({$arguments}, {$variadic})"
            : "{$arguments} + func_get_args()";
    }

    /**
     * 본문 조각을 프록시 메서드 블록 형태로 감싼다.
     *
     * @param list<string> $bodyParts
     */
    private function wrapMethodBody(array $bodyParts): string
    {
        $formattedBodyParts = array_map(
            static fn (string $part): string => "\t\t".trim($part),
            $bodyParts,
        );

        return "\n\t{\n".implode("\n", $formattedBodyParts)."\n\t}";
    }
}
