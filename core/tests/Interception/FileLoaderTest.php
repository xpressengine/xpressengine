<?php

namespace Xpressengine\Tests\Interception;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Xpressengine\Interception\Proxy\Definition;
use Xpressengine\Interception\Proxy\Loader\FileLoader;
use Xpressengine\Interception\Proxy\ProxyConfig;

class FileLoaderTest extends TestCase
{
    public function testGeneratedCodeIsPublishedWithPrivatePermissions(): void
    {
        $directory = sys_get_temp_dir().'/xe-proxy-'.bin2hex(random_bytes(8));
        try {
            $loader = new FileLoader($directory);
            $config = new ProxyConfig(FileLoaderTarget::class);
            $class = $config->getProxyName();
            $loader->load(new Definition($config, '<?php class '.$class.' extends '.FileLoaderTarget::class.' {}'));
            $this->assertSame(42, (new $class)->answer());
            if (PHP_OS_FAMILY !== 'Windows') {
                $this->assertSame(0700, fileperms($directory) & 0777);
                $this->assertSame(0600, fileperms($loader->getProxyPath($class)) & 0777);
            }
        } finally {
            (new Filesystem)->deleteDirectory($directory);
        }
    }

    public function testSymlinkedProxyDirectoryIsNotLoadedOrWritten(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped('Creating symbolic links requires host privileges on Windows.');
        }
        $root = sys_get_temp_dir().'/xe-proxy-link-'.bin2hex(random_bytes(8));
        mkdir($root.'/outside', 0700, true);
        symlink($root.'/outside', $root.'/proxies');
        try {
            $config = new ProxyConfig(FileLoaderTarget::class);
            $loader = new FileLoader($root.'/proxies');
            $this->expectException(RuntimeException::class);
            $loader->load(new Definition($config, '<?php'));
        } finally {
            $this->assertSame([], glob($root.'/outside/*'));
            unlink($root.'/proxies');
            (new Filesystem)->deleteDirectory($root);
        }
    }
}

class FileLoaderTarget
{
    public function answer(): int
    {
        return 42;
    }
}
