<?php

/**
 * Class ProxyConfig
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Proxy;

use ReflectionClass;
use ReflectionMethod;
use Xpressengine\Interception\Exceptions\InvalidClassCodeException;

/**
 * 프록시 생성에 필요한 대상 클래스 메타데이터를 제공한다.
 *
 * - 대상 클래스명과 reflection 메타데이터를 캡슐화한다.
 * - 프록시 클래스명 규칙과 interception 대상 메서드 집합을 제공한다.
 * - readonly 클래스 여부를 노출해 프록시 선언부가 부모 제약을 따르도록 한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ProxyConfig
{
    private readonly string $class;

    /**
     * @var ReflectionClass<object>|null
     */
    private ?ReflectionClass $reflectionClass = null;

    /**
     * @param string $class 프록시 대상 클래스의 FQCN
     */
    public function __construct(string $class)
    {
        $this->class = trim($class, '\\');
    }

    /**
     * 대상 클래스의 ReflectionClass를 반환한다.
     *
     * @return ReflectionClass<object>
     */
    public function getReflectionClass(): ReflectionClass
    {
        return $this->resolveRfc();
    }

    /**
     * 프록시가 가로채야 할 public/protected 메서드 목록을 반환한다.
     *
     * @return array<int, ReflectionMethod>
     */
    public function getTargetMethods(): array
    {
        $reflectionClass = $this->resolveRfc();

        return $reflectionClass->getMethods(
            ReflectionMethod::IS_PUBLIC | ReflectionMethod::IS_PROTECTED,
        );
    }

    /**
     * 프록시가 상속할 실제 대상 클래스명을 반환한다.
     */
    public function getTargetName(): string
    {
        $reflectionClass = $this->resolveRfc();

        return $reflectionClass->getName();
    }

    /**
     * 대상 클래스 정의 파일 경로를 반환한다.
     *
     * interception 대상은 사용자 정의 클래스라는 전제를 둔다.
     */
    public function getTargetPath(): string
    {
        $reflectionClass = $this->resolveRfc();
        $path = $reflectionClass->getFileName();

        if ($path === false) {
            throw new InvalidClassCodeException;
        }

        return $path;
    }

    /**
     * 대상 클래스가 readonly 클래스인지 확인한다.
     */
    public function isReadonlyClass(): bool
    {
        $reflectionClass = $this->resolveRfc();

        return $reflectionClass->isReadOnly();
    }

    /**
     * 파일/메모리 로더가 사용할 프록시 클래스명을 반환한다.
     */
    public function getProxyName(): string
    {
        return 'Proxy_'.str_replace('\\', '_', $this->class);
    }

    /**
     * ReflectionClass 인스턴스를 지연 생성한다.
     *
     * @return ReflectionClass<object>
     */
    private function resolveRfc(): ReflectionClass
    {
        if (! $this->reflectionClass instanceof ReflectionClass) {
            // ReflectionClass 생성 전에 interception 대상이 실제로 로드 가능한 정의인지 먼저 검증한다.
            if (
                ! class_exists($this->class)
                && ! interface_exists($this->class)
                && ! trait_exists($this->class)
            ) {
                throw new InvalidClassCodeException;
            }

            $this->reflectionClass = new ReflectionClass($this->class);
        }

        return $this->reflectionClass;
    }
}
