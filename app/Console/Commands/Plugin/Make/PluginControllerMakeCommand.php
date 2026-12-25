<?php

/**
 * Class PluginControllerMakeCommand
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
use Illuminate\Routing\Console\ControllerMakeCommand;

/**
 * Class PluginControllerMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginControllerMakeCommand extends ControllerMakeCommand
{
    use ResolvesPluginTarget;

    protected $name = 'plugin:make:controller';

    protected function buildModelReplacements(array $replace)
    {
        $modelClass = $this->parseModel(
            $this->option('model'),
        );

        // 참조 모델이 아직 없으면 컨트롤러 생성 전에 플러그인 모델을 선행 생성한다.
        if (! class_exists($modelClass)) {
            $this->call('plugin:make:model', [
                'plugin' => (string) $this->argument('plugin'),
                'name' => $modelClass,
            ]);
        }

        // request 타입 힌트/임포트 치환값을 모델 기준으로 보강해 컨트롤러 스텁에 반영한다.
        $replace = $this->buildFormRequestReplacements(
            $replace,
            $modelClass,
        );

        return array_merge($replace, [
            'DummyFullModelClass' => $modelClass,
            '{{ namespacedModel }}' => $modelClass,
            '{{namespacedModel}}' => $modelClass,
            'DummyModelClass' => class_basename($modelClass),
            '{{ model }}' => class_basename($modelClass),
            '{{model}}' => class_basename($modelClass),
            'DummyModelVariable' => lcfirst(class_basename($modelClass)),
            '{{ modelVariable }}' => lcfirst(class_basename($modelClass)),
            '{{modelVariable}}' => lcfirst(class_basename($modelClass)),
        ]);
    }

    protected function buildParentReplacements()
    {
        $parentModelClass = $this->parseModel(
            $this->option('parent'),
        );

        // 중첩 리소스의 부모 모델도 없으면 동일하게 플러그인 모델을 먼저 생성한다.
        if (! class_exists($parentModelClass)) {
            $this->call('plugin:make:model', [
                'plugin' => (string) $this->argument('plugin'),
                'name' => $parentModelClass,
            ]);
        }

        return [
            'ParentDummyFullModelClass' => $parentModelClass,
            '{{ namespacedParentModel }}' => $parentModelClass,
            '{{namespacedParentModel}}' => $parentModelClass,
            'ParentDummyModelClass' => class_basename($parentModelClass),
            '{{ parentModel }}' => class_basename($parentModelClass),
            '{{parentModel}}' => class_basename($parentModelClass),
            'ParentDummyModelVariable' => lcfirst(class_basename($parentModelClass)),
            '{{ parentModelVariable }}' => lcfirst(class_basename($parentModelClass)),
            '{{parentModelVariable}}' => lcfirst(class_basename($parentModelClass)),
        ];
    }

    protected function buildFormRequestReplacements(array $replace, $modelClass)
    {
        [$namespace, $storeRequestClass, $updateRequestClass] = [
            'Illuminate\\Http', 'Request', 'Request',
        ];

        // `--requests` 옵션 시 app 기본 Request 대신 플러그인 Http\Requests를 생성/참조한다.
        if ($this->option('requests')) {
            $namespace = $this->rootNamespace().'Http\\Requests';

            [$storeRequestClass, $updateRequestClass] = $this->generateFormRequests(
                $modelClass,
                $storeRequestClass,
                $updateRequestClass,
            );
        }

        $namespacedRequests = $namespace.'\\'.$storeRequestClass.';';

        if ($storeRequestClass !== $updateRequestClass) {
            $namespacedRequests .= PHP_EOL.'use '.$namespace.'\\'.$updateRequestClass.';';
        }

        return array_merge($replace, [
            '{{ storeRequest }}' => $storeRequestClass,
            '{{storeRequest}}' => $storeRequestClass,
            '{{ updateRequest }}' => $updateRequestClass,
            '{{updateRequest}}' => $updateRequestClass,
            '{{ namespacedStoreRequest }}' => $namespace.'\\'.$storeRequestClass,
            '{{namespacedStoreRequest}}' => $namespace.'\\'.$storeRequestClass,
            '{{ namespacedUpdateRequest }}' => $namespace.'\\'.$updateRequestClass,
            '{{namespacedUpdateRequest}}' => $namespace.'\\'.$updateRequestClass,
            '{{ namespacedRequests }}' => $namespacedRequests,
            '{{namespacedRequests}}' => $namespacedRequests,
        ]);
    }

    protected function generateFormRequests($modelClass, $storeRequestClass, $updateRequestClass)
    {
        $storeRequestClass = 'Store'.class_basename($modelClass).'Request';
        $updateRequestClass = 'Update'.class_basename($modelClass).'Request';

        $plugin = (string) $this->argument('plugin');

        $this->call('plugin:make:request', [
            'plugin' => $plugin,
            'name' => $storeRequestClass,
        ]);

        $this->call('plugin:make:request', [
            'plugin' => $plugin,
            'name' => $updateRequestClass,
        ]);

        return [
            $storeRequestClass,
            $updateRequestClass,
        ];
    }
}
