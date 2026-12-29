<?php

/**
 * Class SkinMethodResolver
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Renderers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Renderers;

use BadMethodCallException;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\Support\Renderable;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;
use Xpressengine\Skin\Constructs\AbstractSkin as ConstructsAbstractSkin;
use Xpressengine\Skin\Constructs\GenericSkin as ConstructsGenericSkin;

/**
 * Class SkinMethodResolver
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Renderers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinMethodResolver
{
    public function resolve(
        object $skin,
        ?string $view,
        array $except,
        bool $withView = false,
        ?callable $name = null,
    ): ?Closure {
        $view = $this->view($view);
        $method = ($name ?? $this->name(...))($view);

        $reflection = $this->find($skin, $method, $except);

        if ($reflection === null || ! $this->accepts($reflection, $withView)) {
            return null;
        }

        return fn (): Renderable|string => $this->call($skin, $reflection, $view, $withView);
    }

    private function find(object $skin, string $method, array $except): ?ReflectionMethod
    {
        if (str_starts_with($method, '__') || ! method_exists($skin, $method)) {
            return null;
        }

        $reflection = new ReflectionMethod($skin, $method);

        if ($reflection->isPrivate() || $reflection->isStatic() || $reflection->isConstructor() || $reflection->isDestructor()
            || in_array($reflection->getDeclaringClass()->getName(), $except, true)) {
            return null;
        }

        // An override of a framework mutator must not turn it into a view action.
        foreach ([ConstructsAbstractSkin::class, ConstructsGenericSkin::class] as $base) {
            if (method_exists($base, $method)) {
                return null;
            }
        }

        return $reflection;
    }

    private function accepts(ReflectionMethod $method, bool $withView): bool
    {
        foreach ($method->getParameters() as $parameter) {
            if ($parameter->isVariadic() || $parameter->isPassedByReference()) {
                return false;
            }

            if ($this->acceptsView($parameter, $withView)) {
                continue;
            }

            $type = $parameter->getType();

            if ($parameter->getName() === 'view' || (! $parameter->isOptional()
                && (! $type instanceof ReflectionNamedType || $type->isBuiltin()))) {
                return false;
            }
        }

        return true;
    }

    private function acceptsView(ReflectionParameter $parameter, bool $withView): bool
    {
        if (! $withView) {
            return false;
        }

        // Legacy generic skins also use an unnamed first string argument.
        if ($parameter->getName() !== 'view' && ($parameter->getPosition() !== 0 || $parameter->isOptional())) {
            return false;
        }

        $type = $parameter->getType();

        if ($type instanceof ReflectionUnionType) {
            foreach ($type->getTypes() as $member) {
                if ($member instanceof ReflectionNamedType && $member->getName() === 'string') {
                    return true;
                }
            }

            return false;
        }

        return $type === null || ($type instanceof ReflectionNamedType && in_array(
            $type->getName(),
            ['string', 'mixed'],
            true,
        ));
    }

    private function call(object $skin, ReflectionMethod $reflection, string $view, bool $withView): Renderable|string
    {
        $arguments = [];

        foreach ($reflection->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($this->acceptsView($parameter, $withView)) {
                $arguments[] = $view;
            } elseif ($type instanceof ReflectionNamedType && ! $type->isBuiltin()) {
                $class = match ($type->getName()) {
                    'self' => $reflection->getDeclaringClass()->getName(),
                    'parent' => $reflection->getDeclaringClass()->getParentClass()->getName(),
                    default => $type->getName(),
                };
                $arguments[] = Container::getInstance()->make($class);
            } else {
                $arguments[] = $parameter->getDefaultValue();
            }
        }

        $renderResult = $reflection->invokeArgs($skin, $arguments);

        if ($renderResult instanceof Renderable || is_string($renderResult)) {
            return $renderResult;
        }

        if ($renderResult instanceof Htmlable) {
            return $renderResult->toHtml();
        }

        throw new BadMethodCallException('Skin render method must return a renderable instance or string.');
    }

    private function view(?string $view): string
    {
        $view = trim((string) $view);

        if ($view === '') {
            throw new BadMethodCallException('Skin view is not defined.');
        }

        if (preg_match('/\A[A-Za-z0-9._-]+\z/', $view) !== 1) {
            throw new BadMethodCallException('Skin view contains unsupported characters.');
        }

        return $view;
    }

    private function name(string $view): string
    {
        $normalizedView = ucwords(str_replace(['-', '_', '.'], ' ', $view));

        return lcfirst(str_replace(' ', '', $normalizedView));
    }
}
