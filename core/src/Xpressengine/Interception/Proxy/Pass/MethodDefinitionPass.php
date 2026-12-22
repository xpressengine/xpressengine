<?php

/**
 *  This file is part of the Xpressengine package.
 *
 * PHP version 7
 *
 * @category    Interception
 * @package     Xpressengine\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Interception\Proxy\Pass;

use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;
use Xpressengine\Interception\Proxy\ProxyConfig;

/**
 * 타겟 클래스의 프록시 클래스 생성을 위해 필요한 코드를 생성할 때, 프록시 클래스의 Method 선언부의 변환을 담당하는 클래스이다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class MethodDefinitionPass implements Pass
{
    /**
     * 주어진 프록시 클래스 템플릿 코드의 메소드 선언부를 변환한다.
     *
     * @param string $code 프록시 클래스 탬플릿 코드
     * @param ProxyConfig $config 동적으로 생성하려는 프록시 클래스 정보
     *
     * @return string
     */
    public function apply($code, ProxyConfig $config)
    {
        foreach ($config->getTargetMethods() as $method) {
            if ($method->isStatic() || $method->isFinal()) {
                continue;
            }

            $name = $method->getName();

            $methodDef = $method->isProtected() ? '    protected' : '    public';
            $methodDef .= ' function ';
            $methodDef .= $method->returnsReference() ? ' & ' : '';
            $methodDef .= $name;
            $methodDef .= $this->renderParams($method);
            $returnType = $method->getReturnType();

            if ($returnType !== null) {
                $methodDef .= ': '.$this->renderType($returnType, $method);
            }

            $methodDef .= $this->renderMethodBody($method);

            $code = $this->appendToClass($code, $methodDef);
        }

        return $code;
    }

    /**
     * 주어진 메소드의 파라메터 목록을 작성한다.
     *
     * @param ReflectionMethod $method 메소드
     *
     * @return string
     */
    protected function renderParams(ReflectionMethod $method)
    {

        $methodParams = [];
        /**
         * @var ReflectionParameter[] $params
         */
        $params = $method->getParameters();

        foreach ($params as $param) {
            $paramDef = $this->getTypeHintAsString($param);
            $paramDef .= $param->isPassedByReference() ? ' &' : ' ';
            $paramDef .= $param->isVariadic() ? '...' : '';
            $paramDef .= '$'.$param->getName();

            if ($param->isDefaultValueAvailable()) {
                $paramDef .= ' = '.var_export($param->getDefaultValue(), true);
            } elseif ($param->isOptional() && ! $param->isVariadic()) {
                $paramDef .= ' = null';
            }

            $methodParams[] = $paramDef;
        }

        return '('.implode(', ', $methodParams).')';
    }

    /**
     * 작성한 메소드 목록을 클래스 코드에 추가한다.
     *
     * @param string $class 클래스 코드
     * @param string $code 메소드 선언부 코드
     *
     * @return string
     */
    protected function appendToClass($class, $code)
    {
        $lastBrace = strrpos($class, '}');
        $class = substr($class, 0, $lastBrace).$code."\n}\n";

        return $class;
    }

    /**
     * 파라메터의 TypeHint를 반환한다.
     *
     * @param ReflectionParameter $rfp 파라메터 정보
     *
     * @return string
     */
    protected function getTypeHintAsString(ReflectionParameter $rfp)
    {
        $type = $rfp->getType();

        return $type === null ? '' : $this->renderType($type, $rfp);
    }

    private function renderMethodBody(ReflectionMethod $method): string
    {
        if ($method->getName() === '__call') {
            // 어드바이스에는 호출된 이름과 인수 배열 하나를 전달한다.
            [$name, $args] = $method->getParameters();
            $arguments = '$'.$name->getName().', [$'.$args->getName().'], true';
        } else {
            $arguments = '__FUNCTION__, '.$this->renderArguments($method);
        }

        $invoke = "\$this->_proxyMethodCall({$arguments});";

        if (
            $method->isConstructor()
            || in_array((string) $method->getReturnType(), [
                'void',
                'never',
            ], true)
        ) {
            return "    {\n        {$invoke}\n    }";
        }

        if ($method->returnsReference()) {
            return "    {\n        \$ret = {$invoke}\n        return \$ret;\n    }";
        }

        return "    {\n        return {$invoke}\n    }";
    }

    /**
     * func_get_args()는 이름 붙은 가변 인수와 참조를 보존하지 않는다.
     */
    private function renderArguments(ReflectionMethod $method): string
    {
        $params = $method->getParameters();

        if ($method->isVariadic()) {
            $variadic = '$'.array_pop($params)->getName();

            if (! $params) {
                return $variadic;
            }
        }

        $fixed = [];
        $hasReferences = false;

        foreach ($params as $param) {
            $byReference = $param->isPassedByReference();
            $hasReferences = $hasReferences || $byReference;
            $fixed[] = ($byReference ? '&$' : '$').$param->getName();
        }

        if (! isset($variadic) && ! $hasReferences) {
            return 'func_get_args()';
        }

        // 생략한 기본값은 어드바이스와 원본 메소드에도 넘기지 않는다.
        $arguments = '['.implode(', ', $fixed).']';

        if (count($params) > $method->getNumberOfRequiredParameters()) {
            $arguments = "array_slice({$arguments}, 0, func_num_args())";
        }

        return isset($variadic)
            ? "array_merge({$arguments}, {$variadic})"
            : "{$arguments} + func_get_args()";
    }

    private function renderType(ReflectionType $type, ReflectionParameter|ReflectionMethod $member): string
    {
        if (! $type instanceof ReflectionNamedType) {
            $parts = [];

            foreach ($type->getTypes() as $part) {
                $name = $this->renderType($part, $member);
                $parts[] = $part instanceof ReflectionIntersectionType ? '('.$name.')' : $name;
            }

            return implode($type instanceof ReflectionUnionType ? '|' : '&', $parts);
        }

        // self and parent refer to the original declaring class, not the generated proxy.
        $name = $type->getName();

        if ($name === 'self') {
            $name = $member->getDeclaringClass()->getName();
        } elseif ($name === 'parent') {
            $name = $member->getDeclaringClass()->getParentClass()->getName();
        } else {
            return (string) $type;
        }

        return $type->allowsNull() ? '?'.$name : $name;
    }
}
