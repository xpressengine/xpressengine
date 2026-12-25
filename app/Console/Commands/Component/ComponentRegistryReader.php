<?php

/**
 * Class ComponentRegistryReader
 *
 * @category    Console
 * @package     App\Console\Commands\Component
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Console\Commands\Component;

use Xpressengine\Plugin\ComponentInterface;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Register\Container;

/**
 * Class ComponentRegistryReader
 *
 * @category    Console
 * @package     App\Console\Commands\Component
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ComponentRegistryReader
{
    private const array TYPE_ALIASES = [
        'fieldType' => [
            'fieldType',
            'FieldType',
        ],
        'FieldType' => [
            'fieldType',
            'FieldType',
        ],
        'fieldSkin' => [
            'fieldSkin',
            'FieldSkin',
        ],
        'FieldSkin' => [
            'fieldSkin',
            'FieldSkin',
        ],
    ];

    public function __construct(
        private readonly Container $register,
    ) {
    }

    public function all(?string $type = null): array
    {
        $components = [];

        foreach ($this->register->all() as $key => $value) {
            $component = $this->componentRowFromRegisterItem($key, $value, $type);

            if ($component === null) {
                continue;
            }

            $components[] = $component;
        }

        // Register 순서는 부트 순서에 따라 달라질 수 있어 콘솔 출력과 테스트 비교 순서를 고정한다.
        usort(
            $components,
            static fn (array $left, array $right): int => [
                $left['type'],
                $left['id'],
            ] <=> [
                $right['type'],
                $right['id'],
            ],
        );

        return $components;
    }

    public function supportsType(string $type): bool
    {
        return in_array($type, self::supportedTypes(), true);
    }

    public static function supportedTypes(): array
    {
        return [
            'module',
            'skin',
            'settingsSkin',
            'theme',
            'settingsTheme',
            'widget',
            'uiobject',
            'fieldType',
            'FieldType',
            'fieldSkin',
            'FieldSkin',
            'editor',
        ];
    }

    private function componentRowFromRegisterItem(string|int $key, mixed $value, ?string $type): ?array
    {
        if (! $this->isCanonicalComponent($key, $value)) {
            return null;
        }

        $componentClass = $value;
        $componentType = (string) PluginEntity::getComponentType($key);

        if (! $this->matchesType($componentType, $type)) {
            return null;
        }

        return $this->componentRow($key, $componentType, $componentClass);
    }

    private function componentRow(string $id, string $componentType, string $componentClass): array
    {
        return [
            'type' => $componentType,
            'plugin' => $this->componentPlugin($id),
            'id' => $id,
            'name' => (string) ($componentClass::getComponentInfo('name') ?? ''),
            'description' => (string) ($componentClass::getComponentInfo('description') ?? ''),
            'class' => $componentClass,
        ];
    }

    private function componentPlugin(string $componentId): string
    {
        $nameSegment = basename($componentId);

        if (! str_contains($nameSegment, '@')) {
            return '';
        }

        return strtok($nameSegment, '@') ?: '';
    }

    private function isCanonicalComponent(string|int $key, mixed $value): bool
    {
        if (
            ! is_string($key)
            || ! is_string($value)
            || ! class_exists($value)
        ) {
            return false;
        }

        if (! is_subclass_of($value, ComponentInterface::class)) {
            return false;
        }

        return $value::getId() === $key;
    }

    private function matchesType(string $componentType, ?string $requestedType): bool
    {
        if ($requestedType === null) {
            return true;
        }

        return in_array(
            $componentType,
            self::TYPE_ALIASES[$requestedType] ?? [$requestedType],
            true,
        );
    }
}
