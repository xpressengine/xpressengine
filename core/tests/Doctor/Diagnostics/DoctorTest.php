<?php

namespace Xpressengine\Tests\Doctor\Diagnostics;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Xpressengine\Doctor\Diagnostics\Doctor;
use Xpressengine\Doctor\Diagnostics\DoctorStatus;
use Xpressengine\Foundation\Application;

class DoctorTest extends TestCase
{
    public function testInstallPreflightChecksWorkspaceParentsWithoutRequiringAnInstalledSite(): void
    {
        $previous = Container::getInstance();
        $root = sys_get_temp_dir().'/xe-doctor-'.bin2hex(random_bytes(8));
        $files = new Filesystem;
        foreach (['storage/app', 'bootstrap/cache', 'config', 'workspace'] as $directory) {
            $files->makeDirectory($root.'/'.$directory, 0700, true);
        }
        try {
            $application = new Application($root);
            $application->instance('config', new Repository(['app' => ['env' => 'production']]));
            $doctor = new Doctor($application, $files, new DatabaseManager($application, new ConnectionFactory($application)));
            $report = $doctor->inspect(checkDatabase: false, checkDiskSpace: true, additionalDiskPaths: [
                $root.'/workspace/not-created/archive', $root.'/workspace/another',
            ]);
            $paths = [];
            $checks = [];
            foreach ($report->checks() as $check) {
                $checks[$check->name] = $check;
                if ($check->name === 'Disk free space') {
                    $paths[] = $check->context['path'];
                }
            }
            $this->assertSame([realpath($root), realpath($root.'/workspace')], $paths);
            $this->assertSame(DoctorStatus::Skipped, $checks['Database connection']->status);
            $this->assertSame(DoctorStatus::Warning, $checks['Application key']->status);
            $this->assertSame(DoctorStatus::Warning, $checks['XE installed marker']->status);
            $this->assertFalse($checks['Writable path: config/production']->failed());
        } finally {
            Container::setInstance($previous);
            $files->deleteDirectory($root);
        }
    }
}
