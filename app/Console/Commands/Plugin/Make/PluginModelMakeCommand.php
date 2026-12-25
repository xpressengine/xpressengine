<?php

/**
 * Class PluginModelMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Console\Commands\Plugin\Make;

use App\Console\Commands\Plugin\Make\Concerns\ResolvesPluginTarget;
use Illuminate\Foundation\Console\ModelMakeCommand;
use Illuminate\Support\Str;

/**
 * Class PluginModelMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginModelMakeCommand extends ModelMakeCommand
{
    use ResolvesPluginTarget;

    protected $name = 'plugin:make:model';

    protected function getDefaultNamespace($rootNamespace)
    {
        return $rootNamespace.'\\Models';
    }

    protected function createFactory(): void
    {
        $this->call('plugin:make:factory', [
            'plugin' => (string) $this->argument('plugin'),
            'name' => $this->factoryName(),
            '--model' => $this->qualifyClass($this->getNameInput()),
        ]);
    }

    protected function createMigration(): void
    {
        $table = Str::snake(
            Str::pluralStudly(class_basename($this->argument('name'))),
        );

        if ($this->option('pivot')) {
            $table = Str::singular($table);
        }

        // 모델명 기반 테이블명으로 create 마이그레이션을 플러그인 migrations 경로에 생성한다.
        $this->call('plugin:make:migration', [
            'plugin' => (string) $this->argument('plugin'),
            'name' => "create_{$table}_table",
            '--create' => $table,
        ]);
    }

    protected function createSeeder(): void
    {
        $seeder = Str::studly(class_basename($this->argument('name')));

        $this->call('plugin:make:seeder', [
            'plugin' => (string) $this->argument('plugin'),
            'name' => "{$seeder}Seeder",
        ]);
    }

    protected function createController(): void
    {
        $controller = Str::studly(
            class_basename($this->argument('name')),
        );

        $modelName = $this->qualifyClass(
            $this->getNameInput(),
        );

        $this->call('plugin:make:controller', array_filter([
            'plugin' => (string) $this->argument('plugin'),
            'name' => "{$controller}Controller",
            '--model' => $this->option('resource') || $this->option('api') ? $modelName : null,
            '--api' => $this->option('api'),
            '--requests' => $this->option('requests') || $this->option('all'),
            '--test' => $this->option('test'),
            '--pest' => $this->option('pest'),
        ]));
    }

    protected function createFormRequests(): void
    {
        $request = Str::studly(
            class_basename(
                $this->argument('name'),
            ),
        );

        $plugin = (string) $this->argument('plugin');

        $this->call('plugin:make:request', [
            'plugin' => $plugin,
            'name' => "Store{$request}Request",
        ]);

        $this->call('plugin:make:request', [
            'plugin' => $plugin,
            'name' => "Update{$request}Request",
        ]);
    }

    protected function createPolicy(): void
    {
        $plugin = (string) $this->argument('plugin');

        $policy = Str::studly(class_basename(
            $this->argument('name'),
        ));

        $modelClass = $this->qualifyClass(
            $this->getNameInput(),
        );

        // 정책 생성 시 대상 모델 FQCN을 함께 전달해 플러그인 모델 경계를 정확히 연결한다.
        $this->call('plugin:make:policy', [
            'plugin' => $plugin,
            'name' => "{$policy}Policy",
            '--model' => $modelClass,
        ]);
    }

    protected function buildFactoryReplacements()
    {
        if ($this->option('factory') || $this->option('all')) {
            $factory = '\\'.$this->rootNamespace().'Database\\Factories\\'.$this->factoryName();

            return [
                '{{ factory }}' => "use HasFactory;\n\n    protected static function newFactory()\n    {\n        return {$factory}::new();\n    }",
                '{{ factoryImport }}' => 'use Illuminate\\Database\\Eloquent\\Factories\\HasFactory;',
            ];
        }

        return [
            '{{ factory }}' => '//',
            "{{ factoryImport }}\n" => '',
            "{{ factoryImport }}\r\n" => '',
        ];
    }

    private function factoryName(): string
    {
        $model = substr($this->qualifyClass($this->getNameInput()), strlen($this->rootNamespace()));

        return (str_starts_with($model, 'Models\\') ? substr($model, 7) : $model).'Factory';
    }
}
