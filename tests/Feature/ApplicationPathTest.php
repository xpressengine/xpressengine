<?php

namespace Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;
use Xpressengine\Foundation\Application;

class ApplicationPathTest extends TestCase
{
    public function testChangingStorageDoesNotReuseAnotherInstallationsVersionOrProxies(): void
    {
        /** @var Application $app */
        $app = $this->app;
        $original = storage_path();
        $directory = sys_get_temp_dir().'/xe-storage-'.bin2hex(random_bytes(8));
        mkdir($directory.'/app', 0700, true);

        try {
            $app->useStoragePath($directory);
            $this->assertNull($app->getInstalledVersion());
            file_put_contents($directory.'/app/installed', "3.1.3\n");
            $this->assertSame('3.1.3', $app->getInstalledVersion());

            $app->useStoragePath($directory.'/other');
            $this->assertNull($app->getInstalledVersion());
            $this->assertSame($directory.'/other/app/interception', app('path.proxies'));
        } finally {
            $app->useStoragePath($original);
            (new Filesystem())->deleteDirectory($directory);
        }
    }
}
