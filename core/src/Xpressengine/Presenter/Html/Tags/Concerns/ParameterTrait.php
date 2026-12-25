<?php

/**
 * Trait ParameterTrait
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Presenter\Html\Tags\Concerns;

/**
 * Trait ParameterTrait
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait ParameterTrait
{
    protected array $parameters = [];

    public function param(string|array $key, mixed $value = null): static
    {
        if (is_array($key)) {
            $this->parameters = array_merge($this->parameters, $key);

            return $this;
        }

        $this->parameters[$key] = $value;

        return $this;
    }

    protected function buildSource(string $file): string
    {
        $time = $this->mtime($file);
        $fragment = '';
        $fragmentOffset = strpos($file, '#');

        if ($fragmentOffset !== false) {
            $fragment = substr($file, $fragmentOffset);
            $file = substr($file, 0, $fragmentOffset);
        }
        $query = '';
        $queryOffset = strpos($file, '?');

        if ($queryOffset !== false) {
            $query = substr($file, $queryOffset + 1);
            $file = substr($file, 0, $queryOffset);
        }

        if ($this->parameters !== []) {
            $existing = [];
            parse_str($query, $existing);
            $query = http_build_query(array_merge($existing, $this->parameters));
        }

        if ($time !== null) {
            $query .= ($query !== '' ? '&' : '').$time;
        }

        return $file.($query !== '' ? '?'.$query : '').$fragment;
    }

    protected function mtime(string $file): ?int
    {
        $path = $this->findFile($file);

        if ($path === null) {
            return null;
        }

        $time = @filemtime($path);

        return $time === false ? null : $time;
    }

    protected function findFile(string $file): ?string
    {
        $parts = parse_url($file);

        if (
            $parts === false
            || ! isset($parts['host'], $parts['path'])
            || request()->getHost() !== $parts['host']
        ) {
            return null;
        }

        $root = realpath(public_path());

        if ($root === false) {
            return null;
        }

        $boundary = rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $candidate = realpath(public_path(ltrim($parts['path'], '/\\')));

        if (
            $candidate === false
            || ! is_file($candidate)
            || ! str_starts_with($candidate, $boundary)
        ) {
            return null;
        }

        return $candidate;
    }
}
