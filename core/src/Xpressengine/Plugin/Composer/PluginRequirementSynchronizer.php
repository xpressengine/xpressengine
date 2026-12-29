<?php

declare(strict_types=1);

namespace Xpressengine\Plugin\Composer;

use Composer\Factory;
use Composer\Json\JsonFile;
use JsonException;
use RuntimeException;
use Xpressengine\Plugin\MetaFileReader;
use Xpressengine\Plugin\PluginScanner;

final class PluginRequirementSynchronizer
{
    private const string PLUGIN_DIRECTORY = 'plugins';

    private const string SETTINGS = 'storage/app/composer.plugins.json';

    private const string INSTALLED = 'storage/app/installed';

    private const array DEFAULT_REQUIREMENTS = [
        'xpressengine-plugin/board' => '*',
        'xpressengine-plugin/ckeditor' => '*',
        'xpressengine-plugin/claim' => '*',
        'xpressengine-plugin/comment' => '*',
        'xpressengine-plugin/demo_import' => '*',
        'xpressengine-plugin/news_client' => '*',
        'xpressengine-plugin/page' => '*',
        'xpressengine-plugin/together' => '*',
        'xpressengine-plugin/widget_page' => '*',
    ];

    public static function seedDefaults(string $command): bool
    {
        $exists = file_exists(self::SETTINGS);

        if ($exists && (file_exists(self::INSTALLED) || is_dir(self::PLUGIN_DIRECTORY))) {
            return false;
        }

        $writer = self::writer();

        if ($exists && $writer->get('require') !== []) {
            return false;
        }

        foreach (self::defaultRequirements($command) as $name => $version) {
            $writer->addRequire($name, $version);
        }

        self::write($writer);

        return true;
    }

    public static function syncInstalled(): void
    {
        $writer = self::writer();
        $before = $writer->all();
        $after = $writer->reset()->all();

        if (
            ! file_exists(self::INSTALLED)
            && array_intersect_key($before['require'] ?? [], self::DEFAULT_REQUIREMENTS) !== []
            && ($after['require'] === [] && $after['replace'] === [])
        ) {
            throw new RuntimeException(
                'Initial XE plugin installation did not produce any installed plugins. '.
                'Check composer merge-plugin, allow-plugins, repository access, and composer.lock state.',
            );
        }

        if ($before !== $after) {
            self::write($writer);
        }
    }

    /**
     * @return array<string, string>
     */
    private static function defaultRequirements(string $command): array
    {
        $requirements = self::DEFAULT_REQUIREMENTS;

        if ($command !== 'install') {
            return $requirements;
        }

        // The merge plugin resolves seeded packages again during the first install.
        $lock = new JsonFile(Factory::getLockFile(Factory::getComposerFile()));

        if ($lock->exists()) {
            foreach ($lock->read()['packages'] as $package) {
                if (isset($requirements[$package['name']])) {
                    $requirements[$package['name']] = $package['version'];
                }
            }
        }

        return $requirements;
    }

    private static function writer(): ComposerFileWriter
    {
        return new ComposerFileWriter(
            self::SETTINGS,
            new PluginScanner(new MetaFileReader('composer.json'), self::PLUGIN_DIRECTORY, ''),
        );
    }

    private static function write(ComposerFileWriter $writer): void
    {
        try {
            $writer->write(true);
        } catch (JsonException $exception) {
            throw new RuntimeException('Failed to encode XE plugin composer data.', 0, $exception);
        }
    }
}
