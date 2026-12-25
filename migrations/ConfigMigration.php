<?php

/**
 * Class ConfigMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Migrations;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Support\Migration;

/**
 * Class ConfigMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ConfigMigration extends Migration
{
    private const string TABLE = 'config';

    public function install(): void
    {
        $this->createConfig();
    }

    public function checkUpdated($installedVersion = null): bool
    {
        foreach (DB::table(self::TABLE)->where('name', 'captcha')->get(['vars']) as $row) {
            $payload = $row->vars === '' ? [] : json_decode(
                $row->vars,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if ($payload !== $this->canonicalCaptchaConfig($payload)) {
                return false;
            }
        }

        return true;
    }

    public function update($installedVersion = null): void
    {
        $config = app(ConfigManager::class);
        DB::transaction(function () use ($config): void {
            foreach (DB::table(self::TABLE)->where(
                'name',
                'captcha',
            )->lockForUpdate()->get([
                'site_key',
                'vars',
            ]) as $row) {
                $payload = $row->vars === '' ? [] : json_decode(
                    $row->vars,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
                $canonical = $this->canonicalCaptchaConfig($payload);

                if ($canonical !== $payload) {
                    $config->put('captcha', $canonical, siteKey: $row->site_key);
                }
            }
        });
    }

    private function normalizeCredentials(string $driver, array $values): array
    {
        if ($driver === 'google' && array_key_exists('secret', $values)) {
            if (blank($values['secretKey'] ?? null)) {
                $values['secretKey'] = $values['secret'];
            }
            unset($values['secret']);
        }

        return $values;
    }

    private function canonicalCaptchaConfig(array $payload): array
    {
        $configs = $payload['apis'] ?? [];

        foreach ($payload as $name => $values) {
            if (
                is_string($name)
                && ! in_array($name, [
                    'driver',
                    'apis',
                    'xe',
                ], true)
                && is_array($values)
            ) {
                // Preserve the former legacy-block precedence during the one-time upgrade.
                $configs[$name] = array_replace(
                    $this->normalizeCredentials($name, $configs[$name] ?? []),
                    $this->normalizeCredentials($name, $values),
                );
                unset($payload[$name]);
            }
        }

        foreach ($configs as $name => $values) {
            $configs[$name] = $this->normalizeCredentials($name, $values);
        }
        $payload['apis'] = $configs;

        return $payload;
    }

    private function createConfig(): void
    {
        if (Schema::hasTable(self::TABLE)) {
            return;
        }

        Schema::create(
            self::TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('site_key', 50)
                    ->default('default')
                    ->comment('site key. for multi web site support.');

                $blueprint->string('name', 255)
                    ->comment('site name');

                $blueprint->longText('vars')
                    ->default('')
                    ->comment('setting values. JSON data type.');

                $blueprint->primary([
                    'site_key',
                    'name',
                ]);
            }
        );
    }
}
