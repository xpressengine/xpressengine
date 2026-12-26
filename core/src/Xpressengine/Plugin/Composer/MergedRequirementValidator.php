<?php

declare(strict_types=1);

namespace Xpressengine\Plugin\Composer;

use Composer\Factory;
use Composer\Json\JsonFile;
use Composer\Package\Locker;
use Composer\Repository\InstalledRepository;
use Composer\Repository\PlatformRepository;
use Composer\Repository\RootPackageRepository;
use Composer\Script\Event;
use RuntimeException;

final class MergedRequirementValidator
{
    public static function validate(Event $event): void
    {
        $composer = $event->getComposer();
        $root = $composer->getPackage();
        $file = Factory::getComposerFile();

        // A nested merge-plugin update can restore the lock on disk without refreshing Composer's locker.
        $locker = new Locker(
            $event->getIO(),
            new JsonFile(Factory::getLockFile($file)),
            $composer->getInstallationManager(),
            file_get_contents($file),
        );
        $packages = new InstalledRepository([
            $locker->getLockedRepository(),
            new RootPackageRepository(clone $root),
        ]);

        $missing = [];

        foreach ($root->getRequires() as $name => $requirement) {
            if (PlatformRepository::isPlatformPackage($name)) {
                continue;
            }

            if (! $packages->findPackagesWithReplacersAndProviders($name, $requirement->getConstraint())) {
                $missing[] = $name.' ('.$requirement->getPrettyConstraint().')';
            }
        }

        if ($missing !== []) {
            throw new RuntimeException(
                'Composer merge failed: the lock file does not satisfy '.implode(', ', $missing).'. '.
                'Check storage/app/composer.plugins.json, composer.user.json and the package sources in privates/.',
            );
        }
    }
}
