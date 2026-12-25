<?php

/**
 * Class ProxyGenerator
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Proxy
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Proxy;

use Throwable;
use Xpressengine\Interception\Exceptions\ProxyGenerationException;
use Xpressengine\Interception\Exceptions\StubFileNotFoundException;
use Xpressengine\Interception\Proxy\Contracts\Loader;
use Xpressengine\Interception\Proxy\Contracts\ProxyPipe;
use Xpressengine\Interception\Proxy\Loaders\FileLoader;

/**
 * Class ProxyGenerator
 *
 * ProxyConfig를 stub과 pipe 체인에 통과시켜 실제 프록시 클래스를 생성한다.
 *
 * - stub 코드를 읽어 pipe 체인으로 최종 프록시 코드를 만든다.
 * - FileLoader 사용 시 기존 프록시 파일 재사용 여부를 판단한다.
 * - 생성/적재 단계의 예외를 Interception 도메인 예외로 정리한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ProxyGenerator
{
    /**
     * 프록시 클래스 원형 코드를 읽어올 내부 stub 파일 경로다.
     */
    private const string STUB_FILE_PATH = __DIR__.'/../stubs/Proxy.php.stub';

    /**
     * @param array<int, ProxyPipe> $passes
     */
    public function __construct(
        private Loader $loader,
        private array $passes,
    ) {
    }

    /**
     * 현재 로더가 관리하는 프록시 산출물을 정리한다.
     */
    public function clear(): void
    {
        $this->loader->clear();
    }

    /**
     * 대상 클래스용 프록시를 생성하거나 기존 파일 프록시를 재사용한다.
     *
     * @throws ProxyGenerationException 프록시 생성 중 예기치 않은 오류가 발생한 경우
     * @throws StubFileNotFoundException stub 파일을 읽을 수 없는 경우
     */
    public function generate(string $targetClass): string
    {
        try {
            $proxyConfig = new ProxyConfig($targetClass);

            // 파일 프록시가 최신 상태면 재생성하지 않고 기존 산출물만 적재해 바로 재사용한다.
            if ($this->loader instanceof FileLoader && $this->loader->isProxyFileValid($proxyConfig)) {
                $proxyName = $proxyConfig->getProxyName();
                $this->loader->loadProxyFile($proxyName);

                return $proxyName;
            }

            $definition = $this->generateProxyDefinition($proxyConfig);
            $this->loader->load($definition);

            return $definition->getClassName();
        } catch (StubFileNotFoundException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new ProxyGenerationException((int) $exception->getCode(), $exception);
        }
    }

    /**
     * stub 파일에 pipe 체인을 적용해 최종 프록시 정의를 만든다.
     *
     * @throws StubFileNotFoundException stub 파일을 읽을 수 없는 경우
     */
    private function generateProxyDefinition(ProxyConfig $proxyConfig): ProxyDefinition
    {
        $code = $this->ensureStubCode();

        foreach ($this->passes as $pass) {
            $code = $pass->apply($code, $proxyConfig);
        }

        return new ProxyDefinition($proxyConfig, $code);
    }

    /**
     * stub 파일은 현재 프로세스 안에서 한 번만 읽고 재사용한다.
     *
     * @throws StubFileNotFoundException stub 파일을 읽을 수 없는 경우
     */
    private function ensureStubCode(): string
    {
        static $stub = null;

        if ($stub === null) {
            $code = @file_get_contents(self::STUB_FILE_PATH);

            if ($code === false) {
                throw new StubFileNotFoundException(self::STUB_FILE_PATH);
            }

            $stub = $code;
        }

        return $stub;
    }
}
